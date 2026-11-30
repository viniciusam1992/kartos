<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CardMoveCopyWithinBoardTest extends TestCase
{
    use RefreshDatabase;

    private function boardAndCard(): array
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $from = Column::create(['board_id' => $board->id, 'name' => 'To do', 'position' => 0]);
        $to = Column::create(['board_id' => $board->id, 'name' => 'Doing', 'position' => 1]);
        $card = Card::create(['column_id' => $from->id, 'title' => 'Tarefa']);

        return [$board, $card, $to, $admin];
    }

    public function test_move_panel_starts_on_current_board(): void
    {
        [$board, $card, , $admin] = $this->boardAndCard();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->call('toggleMovePanel')
            ->assertSet('moveTargetBoardId', $board->id);
    }

    public function test_card_can_move_to_another_column_of_the_same_board(): void
    {
        [$board, $card, $to, $admin] = $this->boardAndCard();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->call('toggleMovePanel')
            ->set('moveTargetColumnId', $to->id)
            ->call('moveCardToBoard', $card->id)
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: __('app.board.card_moved_same_board'));

        $this->assertSame($to->id, $card->fresh()->column_id);
    }

    public function test_card_can_be_copied_within_the_same_board(): void
    {
        [$board, $card, $to, $admin] = $this->boardAndCard();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->call('toggleMovePanel')
            ->set('moveTargetColumnId', $to->id)
            ->call('copyCardToBoard', $card->id)
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: __('app.board.card_copied_same_board'));

        $this->assertSame(1, Card::where('column_id', $to->id)->count());
        $this->assertSame($to->id, Card::where('column_id', $to->id)->sole()->column_id);
        $this->assertSame($card->id, $card->fresh()->id);
    }
}
