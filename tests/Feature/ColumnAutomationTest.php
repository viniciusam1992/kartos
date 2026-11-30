<?php

namespace Tests\Feature;

use App\Enums\AutomationAction;
use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\CardActionLog;
use App\Models\Column;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ColumnAutomationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private Board $board;

    private Column $from;

    private Column $to;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->member = User::factory()->create();

        $this->board = Board::create(['name' => 'B', 'created_by' => $this->admin->id]);
        $this->board->users()->attach($this->admin->id, ['role' => 'admin']);
        $this->board->users()->attach($this->member->id, ['role' => 'member']);

        $this->from = Column::create(['board_id' => $this->board->id, 'name' => 'To do', 'position' => 0]);
        $this->to = Column::create(['board_id' => $this->board->id, 'name' => 'Doing', 'position' => 1]);
    }

    private function rule(AutomationAction $action, int $offset = 0): void
    {
        $this->to->automations()->create(['action' => $action->value, 'offset' => $offset]);
    }

    private function card(): Card
    {
        return Card::create([
            'column_id' => $this->from->id,
            'title' => 'C',
            'position' => 0,
            'due_date' => '2020-01-01',
            'start_date' => '2020-01-01',
        ]);
    }

    private function move(Card $card, Column $target): void
    {
        Livewire::actingAs($this->admin)
            ->test(Show::class, ['board' => $this->board])
            ->call('moveCard', $card->id, $target->id, 0)
            ->assertHasNoErrors();
    }

    public function test_set_due_date_applies_offset_from_today(): void
    {
        $this->rule(AutomationAction::SET_DUE_DATE, 3);

        $card = $this->card();
        $this->move($card, $this->to);

        $this->assertSame(today()->addDays(3)->toDateString(), $card->fresh()->due_date->toDateString());
        $this->assertSame('2020-01-01', $card->fresh()->start_date->toDateString());
    }

    public function test_set_start_date_applies_offset(): void
    {
        $this->rule(AutomationAction::SET_START_DATE);

        $card = $this->card();
        $this->move($card, $this->to);

        $this->assertSame(today()->toDateString(), $card->fresh()->start_date->toDateString());
    }

    public function test_clear_actions(): void
    {
        $this->rule(AutomationAction::CLEAR_DUE_DATE);
        $this->rule(AutomationAction::CLEAR_START_DATE);

        $card = $this->card();
        $this->move($card, $this->to);

        $this->assertNull($card->fresh()->due_date);
        $this->assertNull($card->fresh()->start_date);
    }

    public function test_done_actions(): void
    {
        $this->rule(AutomationAction::MARK_DONE);

        $card = $this->card();
        $this->move($card, $this->to);
        $this->assertTrue($card->fresh()->is_done);

        $notDone = Card::create([
            'column_id' => $this->from->id,
            'title' => 'C2',
            'position' => 0,
            'is_done' => true,
        ]);
        $this->to->automations()->delete();
        $this->rule(AutomationAction::MARK_NOT_DONE);
        $this->move($notDone, $this->to);
        $this->assertFalse($notDone->fresh()->is_done);
    }

    public function test_archive_rule_is_offered_and_archives_versions_and_tasks(): void
    {
        $options = Livewire::actingAs($this->admin)
            ->test(Show::class, ['board' => $this->board])
            ->instance()->columnAutomationOptions;

        $this->assertArrayHasKey(AutomationAction::MARK_DONE->value, $options);
        $this->assertArrayHasKey(AutomationAction::ARCHIVE->value, $options);

        $this->rule(AutomationAction::ARCHIVE);

        $task = $this->card();
        $this->move($task, $this->to);

        $version = Card::create([
            'column_id' => $this->from->id,
            'title' => 'V',
            'position' => 1,
            'is_version' => true,
        ]);
        $this->move($version, $this->to);

        $this->assertNotNull(Card::withoutGlobalScope('active')->findOrFail($task->id)->archived_at);
        $this->assertNotNull(Card::withoutGlobalScope('active')->findOrFail($version->id)->archived_at);
    }

    public function test_multiple_rules_on_the_same_column_all_apply(): void
    {
        $this->rule(AutomationAction::SET_DUE_DATE, 5);
        $this->rule(AutomationAction::MARK_DONE);
        $this->rule(AutomationAction::SET_START_DATE);

        $card = $this->card();
        $this->move($card, $this->to);

        $fresh = $card->fresh();
        $this->assertSame(today()->addDays(5)->toDateString(), $fresh->due_date->toDateString());
        $this->assertSame(today()->toDateString(), $fresh->start_date->toDateString());
        $this->assertTrue($fresh->is_done);
    }

    public function test_automations_are_logged_once_per_list(): void
    {
        $this->rule(AutomationAction::SET_DUE_DATE, 3);
        $this->rule(AutomationAction::MARK_DONE);
        $tag = Tag::create(['board_id' => $this->board->id, 'name' => 'Urgente']);
        $this->to->automations()->create([
            'action' => AutomationAction::ADD_TAG->value,
            'tag_id' => $tag->id,
        ]);

        $card = $this->card();
        $this->move($card, $this->to);

        $logs = CardActionLog::where('card_id', $card->id)->where('action', 'automation')->get();

        $this->assertCount(1, $logs);
        $this->assertNull($logs->first()->user_id);
        $rules = [
            AutomationAction::SET_DUE_DATE->logLabel(3),
            AutomationAction::MARK_DONE->logLabel(),
            AutomationAction::ADD_TAG->logLabel(tagName: $tag->name),
        ];
        $this->assertSame(['rules' => $rules], $logs->first()->meta);

        $component = Livewire::actingAs($this->admin)->test(Show::class, ['board' => $this->board]);
        $component->update(calls: [[
            'method' => 'openCardLog',
            'params' => [$card->id],
            'path' => '',
            'metadata' => ['island' => ['name' => 'logModal', 'mode' => 'morph']],
        ]]);
        $fragment = implode('', $component->effects['islandFragments'] ?? []);

        $this->assertStringContainsString($rules[0], $fragment);
        $this->assertStringContainsString($rules[1], $fragment);
        $this->assertStringContainsString('Marcado como Concluído', $fragment);
        $this->assertStringContainsString(today()->addDays(3)->format('d/m/Y'), $fragment);
        $this->assertStringContainsString('Urgente', $fragment);
        $this->assertStringNotContainsString('Aplicou automações da lista', $fragment);

        $automationLine = collect(explode("\n", $fragment))
            ->first(fn (string $line) => str_contains($line, $rules[0]));
        $this->assertStringNotContainsString($this->admin->name, $automationLine);
        $this->assertStringContainsString('data-lucide="zap"', $fragment);
    }

    public function test_column_without_rules_leaves_card_untouched(): void
    {
        $card = $this->card();
        $this->move($card, $this->to);

        $this->assertSame('2020-01-01', $card->fresh()->due_date->toDateString());
        $this->assertFalse($card->fresh()->is_done);
    }

    public function test_reordering_inside_same_column_does_not_trigger_rules(): void
    {
        $this->from->automations()->create(['action' => AutomationAction::CLEAR_DUE_DATE->value]);

        $card = $this->card();
        $this->move($card, $this->from);

        $this->assertSame('2020-01-01', $card->fresh()->due_date->toDateString());
    }

    public function test_admin_can_add_a_rule_from_the_modal(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Show::class, ['board' => $this->board])
            ->call('startEditColumnAutomation', $this->to->id)
            ->assertSet('automationColumnId', $this->to->id)
            ->set('automationAction', AutomationAction::SET_DUE_DATE->value)
            ->set('automationOffset', 7)
            ->call('addColumnAutomation')
            ->assertHasNoErrors()
            ->assertSet('automationAction', null);

        $this->assertDatabaseHas('column_automations', [
            'column_id' => $this->to->id,
            'action' => AutomationAction::SET_DUE_DATE->value,
            'offset' => 7,
        ]);
    }

    public function test_offset_is_reset_when_action_does_not_need_it(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Show::class, ['board' => $this->board])
            ->call('startEditColumnAutomation', $this->to->id)
            ->set('automationAction', AutomationAction::MARK_DONE->value)
            ->set('automationOffset', 42)
            ->call('addColumnAutomation')
            ->assertHasNoErrors();

        $this->assertSame(0, $this->to->automations()->first()->offset);
    }

    public function test_duplicate_action_is_rejected_with_inline_error(): void
    {
        $this->rule(AutomationAction::MARK_DONE);

        Livewire::actingAs($this->admin)
            ->test(Show::class, ['board' => $this->board])
            ->call('startEditColumnAutomation', $this->to->id)
            ->set('automationAction', AutomationAction::MARK_DONE->value)
            ->call('addColumnAutomation')
            ->assertHasErrors('automationAction');

        $this->assertSame(1, $this->to->automations()->count());
    }

    public function test_admin_can_remove_a_rule(): void
    {
        $this->rule(AutomationAction::MARK_DONE);
        $id = $this->to->automations()->first()->id;

        Livewire::actingAs($this->admin)
            ->test(Show::class, ['board' => $this->board])
            ->call('startEditColumnAutomation', $this->to->id)
            ->call('removeColumnAutomation', $id)
            ->assertHasNoErrors();

        $this->assertSame(0, $this->to->automations()->count());
    }

    /**
     * Livewire's test broker swallows abort(), so these assert the observable
     * effect (nothing changed) instead of the thrown exception.
     */
    public function test_cannot_remove_a_rule_from_another_column(): void
    {
        $this->rule(AutomationAction::MARK_DONE);
        $id = $this->to->automations()->first()->id;

        Livewire::actingAs($this->admin)
            ->test(Show::class, ['board' => $this->board])
            ->call('startEditColumnAutomation', $this->from->id)
            ->call('removeColumnAutomation', $id);

        $this->assertSame(1, $this->to->automations()->count());
    }

    public function test_non_admin_cannot_open_the_modal(): void
    {
        Livewire::actingAs($this->member)
            ->test(Show::class, ['board' => $this->board])
            ->call('startEditColumnAutomation', $this->to->id)
            ->assertSet('automationColumnId', null);
    }

    public function test_non_admin_cannot_add_a_rule(): void
    {
        Livewire::actingAs($this->member)
            ->test(Show::class, ['board' => $this->board])
            ->set('automationColumnId', $this->to->id)
            ->set('automationAction', AutomationAction::MARK_DONE->value)
            ->call('addColumnAutomation');

        $this->assertSame(0, $this->to->automations()->count());
    }

    public function test_cannot_configure_a_column_from_another_board(): void
    {
        $other = User::factory()->create();
        $otherBoard = Board::create(['name' => 'Other', 'created_by' => $other->id]);
        $otherBoard->users()->attach($other->id, ['role' => 'admin']);
        $otherColumn = Column::create(['board_id' => $otherBoard->id, 'name' => 'X', 'position' => 0]);

        Livewire::actingAs($this->admin)
            ->test(Show::class, ['board' => $this->board])
            ->call('startEditColumnAutomation', $otherColumn->id)
            ->assertSet('automationColumnId', null);
    }

    public function test_invalid_action_is_rejected(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Show::class, ['board' => $this->board])
            ->call('startEditColumnAutomation', $this->to->id)
            ->set('automationAction', 'drop_everything')
            ->call('addColumnAutomation')
            ->assertHasErrors('automationAction');

        $this->assertSame(0, $this->to->automations()->count());
    }

    public function test_deleting_a_column_removes_its_rules(): void
    {
        $this->rule(AutomationAction::MARK_DONE);

        $this->to->delete();

        $this->assertSame(0, $this->to->automations()->count());
    }
}
