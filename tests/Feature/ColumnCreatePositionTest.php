<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ColumnCreatePositionTest extends TestCase
{
    use RefreshDatabase;

    private function boardWithColumns(int $count = 3): array
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);

        $columns = collect();
        for ($i = 0; $i < $count; $i++) {
            $columns->push(Column::create(['board_id' => $board->id, 'name' => "Col $i", 'position' => $i]));
        }

        return [$board, $columns, $admin];
    }

    private function positions(Board $board): array
    {
        return Column::where('board_id', $board->id)->orderBy('position')->pluck('name')->all();
    }

    public function test_creates_column_after_selected_column(): void
    {
        [$board, $columns, $admin] = $this->boardWithColumns();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateListModal')
            ->set('newColumnName', 'Nova Lista')
            ->set('newColumnAfterId', $columns[1]->id)
            ->call('createColumn');

        $this->assertSame(['Col 0', 'Col 1', 'Nova Lista', 'Col 2'], $this->positions($board));
    }

    public function test_creates_column_at_beginning_after_first_column(): void
    {
        [$board, $columns, $admin] = $this->boardWithColumns();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateListModal')
            ->set('newColumnName', 'Primeira Nova')
            ->set('newColumnAfterId', $columns[0]->id)
            ->call('createColumn');

        $this->assertSame(['Col 0', 'Primeira Nova', 'Col 1', 'Col 2'], $this->positions($board));
    }

    public function test_creates_column_at_end_when_after_is_last(): void
    {
        [$board, $columns, $admin] = $this->boardWithColumns();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateListModal')
            ->set('newColumnName', 'Final')
            ->set('newColumnAfterId', $columns[2]->id)
            ->call('createColumn');

        $this->assertSame(['Col 0', 'Col 1', 'Col 2', 'Final'], $this->positions($board));
    }

    public function test_creates_column_at_end_when_after_id_is_null(): void
    {
        [$board, $columns, $admin] = $this->boardWithColumns();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateListModal')
            ->set('newColumnName', 'Sem After')
            ->set('newColumnAfterId', null)
            ->call('createColumn');

        $this->assertSame(['Col 0', 'Col 1', 'Col 2', 'Sem After'], $this->positions($board));
    }

    public function test_creates_column_at_end_when_after_column_not_found(): void
    {
        [$board, $columns, $admin] = $this->boardWithColumns(3);
        $otherBoard = Board::create(['name' => 'X', 'created_by' => $admin->id]);
        $foreignColumn = Column::create(['board_id' => $otherBoard->id, 'name' => 'Foreign', 'position' => 0]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateListModal')
            ->set('newColumnName', 'Fim')
            ->set('newColumnAfterId', $foreignColumn->id)
            ->call('createColumn');

        $this->assertSame(['Col 0', 'Col 1', 'Col 2', 'Fim'], $this->positions($board));
    }

    public function test_open_modal_defaults_after_id_to_first_column(): void
    {
        [$board, $columns, $admin] = $this->boardWithColumns();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateListModal')
            ->assertSet('newColumnAfterId', $columns[0]->id);
    }
}
