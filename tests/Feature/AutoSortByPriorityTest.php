<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\Priority;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AutoSortByPriorityTest extends TestCase
{
    use RefreshDatabase;

    private function boardWithColumnAndPriorities(): array
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $column = Column::create([
            'board_id' => $board->id,
            'name' => 'To do',
            'position' => 0,
            'auto_sort_priority' => true,
        ]);
        $high = Priority::create(['board_id' => $board->id, 'name' => 'Alta', 'sort' => 1, 'color' => '#ef4444']);
        $low = Priority::create(['board_id' => $board->id, 'name' => 'Baixa', 'sort' => 3, 'color' => '#22c55e']);

        Card::create(['column_id' => $column->id, 'title' => 'Low first', 'position' => 0, 'priority_id' => $low->id]);
        Card::create(['column_id' => $column->id, 'title' => 'High', 'position' => 1, 'priority_id' => $high->id]);

        auth()->login($admin);

        return [$column, $high];
    }

    public function test_column_auto_sort_enabled_by_default(): void
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);

        $column = Column::create(['board_id' => $board->id, 'name' => 'To do', 'position' => 0]);

        $this->assertTrue($column->fresh()->auto_sort_priority);
    }

    public function test_renders_cards_by_priority_when_auto_sort_enabled(): void
    {
        [$column] = $this->boardWithColumnAndPriorities();

        $html = Livewire::test(Show::class, ['board' => $column->board])->html();

        $this->assertTrue(
            strpos($html, 'High') < strpos($html, 'Low first'),
            'Cards should render by priority (High before Low).'
        );
    }

    public function test_renders_cards_by_position_when_auto_sort_disabled(): void
    {
        [$column] = $this->boardWithColumnAndPriorities();
        $column->update(['auto_sort_priority' => false]);

        $html = Livewire::test(Show::class, ['board' => $column->fresh()->board])->html();

        $this->assertTrue(
            strpos($html, 'Low first') < strpos($html, 'High'),
            'Cards should render by position when auto-sort is off (Low first).'
        );
    }

    public function test_toggle_disables_priority_sorting(): void
    {
        [$column] = $this->boardWithColumnAndPriorities();

        Livewire::test(Show::class, ['board' => $column->board])
            ->call('toggleColumnAutoSort', $column->id);

        $this->assertFalse($column->fresh()->auto_sort_priority);
    }
}