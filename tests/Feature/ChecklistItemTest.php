<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\CardChecklistItem;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChecklistItemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Board $board;
    private Card $card;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->board = Board::create(['name' => 'Checklist Board', 'created_by' => $this->admin->id]);
        $this->board->users()->attach($this->admin->id, ['role' => 'admin']);
        $column = Column::create(['board_id' => $this->board->id, 'name' => 'To Do', 'position' => 0]);
        $this->card = Card::create(['column_id' => $column->id, 'title' => 'Task']);

        auth()->login($this->admin);
    }

    public function test_edit_checklist_item(): void
    {
        $item = $this->card->checklistItems()->create(['title' => 'Original', 'position' => 0]);

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('startEditChecklistItem', $item->id)
            ->set('editingChecklistItemBody', 'Atualizado')
            ->call('updateChecklistItem')
            ->assertHasNoErrors();

        $this->assertEquals('Atualizado', $item->refresh()->title);
    }

    public function test_move_checklist_item_up(): void
    {
        $a = $this->card->checklistItems()->create(['title' => 'A', 'position' => 0]);
        $b = $this->card->checklistItems()->create(['title' => 'B', 'position' => 1]);
        $c = $this->card->checklistItems()->create(['title' => 'C', 'position' => 2]);

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('moveChecklistItem', $c->id, -1);

        $this->assertSame(1, $c->fresh()->position);
        $this->assertSame(2, $b->fresh()->position);
        $this->assertSame(0, $a->fresh()->position);
    }
}