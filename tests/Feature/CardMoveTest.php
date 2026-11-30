<?php

namespace Tests\Feature;

use App\Enums\BoardPermission;
use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CardMoveTest extends TestCase
{
    use RefreshDatabase;

    private function boardWithCard(): array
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

    public function test_admin_moves_card_without_being_assigned(): void
    {
        [$board, $card, , $to, $admin] = $this->boardWithCard();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('moveCard', $card->id, $to->id, 0);

        $this->assertSame($to->id, $card->fresh()->column_id);
    }

    public function test_developer_moves_card_without_any_permission(): void
    {
        [$board, $card, , $to] = $this->boardWithCard();
        $developer = $this->member($board);
        $card->assignees()->attach($developer->id, ['role' => 'developer']);

        Livewire::actingAs($developer)
            ->test(Show::class, ['board' => $board])
            ->call('moveCard', $card->id, $to->id, 0);

        $this->assertSame($to->id, $card->fresh()->column_id);
    }

    public function test_tester_moves_card_without_any_permission(): void
    {
        [$board, $card, , $to] = $this->boardWithCard();
        $tester = $this->member($board);
        $card->testers()->attach($tester->id, ['role' => 'tester']);

        Livewire::actingAs($tester)
            ->test(Show::class, ['board' => $board])
            ->call('moveCard', $card->id, $to->id, 0);

        $this->assertSame($to->id, $card->fresh()->column_id);
    }

    public function test_member_with_edit_permission_cannot_move_unassigned_card(): void
    {
        [$board, $card, , $to] = $this->boardWithCard();
        $member = $this->member($board, [BoardPermission::EDIT_CARD]);

        $this->withoutExceptionHandling();
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);

        Livewire::actingAs($member)
            ->test(Show::class, ['board' => $board])
            ->call('moveCard', $card->id, $to->id, 0);
    }

    public function test_board_marks_cards_the_member_cannot_move(): void
    {
        [$board] = $this->boardWithCard();
        $member = $this->member($board);

        Livewire::actingAs($member)
            ->test(Show::class, ['board' => $board])
            ->assertSee('data-can-move="false"', false);
    }

    public function test_developer_can_move_version_when_assigned(): void
    {
        [$board, $card, , $to] = $this->boardWithCard();
        $card->update(['is_version' => true]);
        $developer = $this->member($board);
        $card->assignees()->attach($developer->id, ['role' => 'developer']);

        Livewire::actingAs($developer)
            ->test(Show::class, ['board' => $board])
            ->call('moveCard', $card->id, $to->id, 0);

        $this->assertSame($to->id, $card->fresh()->column_id);
    }
}
