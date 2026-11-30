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

class CardMetaCountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_without_people_shows_avatar_placeholder(): void
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $column = Column::create(['board_id' => $board->id, 'name' => 'To Do', 'position' => 0]);
        Card::create(['column_id' => $column->id, 'title' => 'Task', 'position' => 0]);

        auth()->login($admin);

        Livewire::test(Show::class, ['board' => $board])
            ->assertSee('avatar-pick-add', false);
    }

    public function test_comments_count_survives_modal_open(): void
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $column = Column::create(['board_id' => $board->id, 'name' => 'To Do', 'position' => 0]);
        $card = Card::create(['column_id' => $column->id, 'title' => 'Task']);
        $card->comments()->create(['user_id' => $admin->id, 'body' => 'oi']);

        auth()->login($admin);

        Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->assertSet('board.columns.0.cards.0.comments_count', 1);
    }

    public function test_comments_count_survives_modal_close(): void
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $column = Column::create(['board_id' => $board->id, 'name' => 'To Do', 'position' => 0]);
        $card = Card::create(['column_id' => $column->id, 'title' => 'Task']);
        $card->comments()->create(['user_id' => $admin->id, 'body' => 'oi']);

        auth()->login($admin);

        Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->call('closeCardModal')
            ->assertSet('board.columns.0.cards.0.comments_count', 1);
    }
}