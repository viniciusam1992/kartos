<?php

namespace Tests\Feature;

use App\Enums\BoardPermission;
use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\CardActionLog;
use App\Models\Column;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CardActionLogTest extends TestCase
{
    use RefreshDatabase;

    private function boardSetup(): array
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $from = Column::create(['board_id' => $board->id, 'name' => 'To do', 'position' => 0]);
        $to = Column::create(['board_id' => $board->id, 'name' => 'Doing', 'position' => 1]);
        $card = Card::create(['column_id' => $from->id, 'title' => 'Tarefa']);

        return [$board, $card, $from, $to, $admin];
    }

    private function member(Board $board, array $permissions = []): User
    {
        $member = User::factory()->create();
        $board->users()->attach($member->id, ['role' => 'member']);
        foreach ($permissions as $permission) {
            $board->memberPermissions()->insert([
                'board_id' => $board->id,
                'user_id' => $member->id,
                'permission' => $permission->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $member;
    }

    public function test_move_between_columns_creates_log(): void
    {
        [$board, $card, , $to, $admin] = $this->boardSetup();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('moveCard', $card->id, $to->id, 0);

        $this->assertDatabaseHas('card_action_logs', [
            'card_id' => $card->id,
            'action' => 'moved',
        ]);
        $log = CardActionLog::first();
        $this->assertSame('To do', $log->meta['from_column'] ?? null);
        $this->assertSame('Doing', $log->meta['to_column'] ?? null);
    }

    public function test_reorder_in_same_column_does_not_create_log(): void
    {
        [$board, $card, $from, , $admin] = $this->boardSetup();
        Card::create(['column_id' => $from->id, 'title' => 'Outra', 'position' => 1]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('moveCard', $card->id, $from->id, 1);

        $this->assertDatabaseMissing('card_action_logs', ['card_id' => $card->id, 'action' => 'moved']);
    }

    public function test_toggle_done_creates_concluded_and_reopened_logs(): void
    {
        [$board, $card, , , $admin] = $this->boardSetup();
        $card->assignees()->attach($admin->id, ['role' => 'developer']); // not required for admin, harmless

        $component = Livewire::actingAs($admin)->test(Show::class, ['board' => $board]);
        $component->call('toggleCardDone', $card->id);
        $component->call('toggleCardDone', $card->id);

        $this->assertDatabaseHas('card_action_logs', ['card_id' => $card->id, 'action' => 'concluded']);
        $this->assertDatabaseHas('card_action_logs', ['card_id' => $card->id, 'action' => 'reopened']);
    }

    public function test_archive_and_restore_create_logs(): void
    {
        [$board, $card, , , $admin] = $this->boardSetup();

        $component = Livewire::actingAs($admin)->test(Show::class, ['board' => $board]);
        $component->call('archiveCard', $card->id);
        $component->call('unarchiveCard', $card->id);

        $this->assertDatabaseHas('card_action_logs', ['card_id' => $card->id, 'action' => 'archived']);
        $this->assertDatabaseHas('card_action_logs', ['card_id' => $card->id, 'action' => 'restored']);
    }

    public function test_history_entries_reach_log_modal_island(): void
    {
        [$board, $card, , , $admin] = $this->boardSetup();

        CardActionLog::create([
            'card_id' => $card->id,
            'board_id' => $board->id,
            'user_id' => $admin->id,
            'action' => 'concluded',
            'created_at' => now(),
        ]);

        $component = Livewire::actingAs($admin)->test(Show::class, ['board' => $board]);

        // E o que o clique dentro do modal do cartao manda: a acao marcada
        // com a island de origem. O historico precisa vir no fragmento.
        $component->update(calls: [[
            'method' => 'openCardLog',
            'params' => [$card->id],
            'path' => '',
            'metadata' => ['island' => ['name' => 'logModal', 'mode' => 'morph']],
        ]]);

        $fragment = implode('', $component->effects['islandFragments'] ?? []);

        $this->assertStringContainsString(__('app.log.concluded'), $fragment);
        $this->assertMatchesRegularExpression('/' . preg_quote($admin->name, '/') . '<\/span>(?:\s|<!--.*?-->)*concluiu/u', $fragment);
        $this->assertStringNotContainsString(__('app.log.empty'), $fragment);
    }

    public function test_card_field_changes_are_logged(): void
    {
        [$board, $card, , , $admin] = $this->boardSetup();
        $system = $board->systems()->create(['name' => 'Kanban', 'color' => '#000000']);
        $priority = $board->priorities()->create(['name' => 'Alta', 'color' => '#000000']);
        $type = $board->types()->create(['name' => 'Bug', 'color' => '#000000']);
        $developer = User::factory()->create(['name' => 'Ana']);
        $tester = User::factory()->create(['name' => 'Bia']);
        $tag = Tag::create(['board_id' => $board->id, 'name' => 'Urgente']);

        $component = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->set('cardDescription', 'Texto novo')
            ->set('cardSystemId', $system->id)
            ->set('cardPriorityId', $priority->id)
            ->set('cardTypeId', $type->id)
            ->set('cardStartDate', '2026-12-01')
            ->set('cardDueDate', '2026-12-15')
            ->set('cardAssignees', [$developer->id])
            ->set('cardTesters', [$tester->id])
            ->set('cardTagIds', [$tag->id]);

        $expected = [
            ['field_changed', ['field' => 'description', 'from' => null, 'to' => 'Texto novo']],
            ['field_changed', ['field' => 'system', 'from' => null, 'to' => 'Kanban']],
            ['field_changed', ['field' => 'priority', 'from' => null, 'to' => 'Alta']],
            ['field_changed', ['field' => 'type', 'from' => null, 'to' => 'Bug']],
            ['date_changed', ['field' => 'start_date', 'from' => null, 'to' => '2026-12-01']],
            ['date_changed', ['field' => 'due_date', 'from' => null, 'to' => '2026-12-15']],
            ['people_changed', ['change' => 'developer_added', 'names' => 'Ana']],
            ['people_changed', ['change' => 'tester_added', 'names' => 'Bia']],
            ['tag_changed', ['change' => 'tag_added', 'names' => 'Urgente']],
        ];

        $logs = CardActionLog::where('card_id', $card->id)->get();

        foreach ($expected as [$action, $meta]) {
            $this->assertTrue($logs->contains(
                fn (CardActionLog $log) => $log->action === $action && $log->meta === $meta
            ), json_encode([$action, $meta]));
        }

        $component->set('newChecklistItem', 'Item A')->call('addChecklistItem');
        $item = $card->checklistItems()->firstOrFail();
        $component->call('toggleChecklistItem', $item->id);

        $logs = CardActionLog::where('card_id', $card->id)->get();

        foreach ([
            ['change' => 'checklist_added', 'name' => 'Item A'],
            ['change' => 'checklist_completed', 'name' => 'Item A'],
        ] as $meta) {
            $this->assertTrue($logs->contains(
                fn (CardActionLog $log) => $log->action === 'checklist_changed' && $log->meta === $meta
            ), json_encode($meta));
        }

        $component->update(calls: [[
            'method' => 'openCardLog',
            'params' => [$card->id],
            'path' => '',
            'metadata' => ['island' => ['name' => 'logModal', 'mode' => 'morph']],
        ]]);
        $fragment = implode('', $component->effects['islandFragments'] ?? []);

        $this->assertStringContainsString('alterou Descrição de — para Texto novo', $fragment);
        $this->assertStringContainsString('definiu Data de Início como 01/12/2026', $fragment);
        $this->assertStringContainsString('definiu Data de Entrega como 15/12/2026', $fragment);
        $this->assertStringContainsString('adicionou Ana ao Desenvolvimento', $fragment);
        $this->assertStringContainsString('adicionou Bia à Conferência', $fragment);
        $this->assertStringContainsString('adicionou a etiqueta Urgente', $fragment);
        $this->assertStringContainsString('concluiu o item de checklist Item A', $fragment);
    }

    public function test_history_visible_to_admin(): void
    {
        [$board, $card, , , $admin] = $this->boardSetup();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCardLog', $card->id)
            ->assertSet('showCardLogModal', true);
    }

    public function test_history_forbidden_to_member_without_permission(): void
    {
        [$board, $card] = $this->boardSetup();
        $member = $this->member($board);

        $this->withoutExceptionHandling();
        $this->expectException(AuthorizationException::class);
        Livewire::actingAs($member)
            ->test(Show::class, ['board' => $board])
            ->call('openCardLog', $card->id);
    }

    public function test_history_visible_to_member_with_view_history_permission(): void
    {
        [$board, $card, , , $admin] = $this->boardSetup();
        $member = $this->member($board, [BoardPermission::VIEW_HISTORY]);

        Livewire::actingAs($member)
            ->test(Show::class, ['board' => $board])
            ->call('openCardLog', $card->id)
            ->assertSet('showCardLogModal', true);
    }
}
