<?php

namespace Tests\Feature;

use App\Enums\BoardPermission;
use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ColumnMoveTest extends TestCase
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

    public function test_moves_column_right(): void
    {
        [$board, $columns, $admin] = $this->boardWithColumns();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('moveColumn', $columns[0]->id, 'right');

        $this->assertSame(['Col 1', 'Col 0', 'Col 2'], $this->positions($board));
    }

    public function test_moves_column_left(): void
    {
        [$board, $columns, $admin] = $this->boardWithColumns();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('moveColumn', $columns[2]->id, 'left');

        $this->assertSame(['Col 0', 'Col 2', 'Col 1'], $this->positions($board));
    }

    public function test_does_not_move_last_column_right(): void
    {
        [$board, $columns, $admin] = $this->boardWithColumns();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('moveColumn', $columns[2]->id, 'right');

        $this->assertSame(['Col 0', 'Col 1', 'Col 2'], $this->positions($board));
    }

    public function test_does_not_move_first_column_left(): void
    {
        [$board, $columns, $admin] = $this->boardWithColumns();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('moveColumn', $columns[0]->id, 'left');

        $this->assertSame(['Col 0', 'Col 1', 'Col 2'], $this->positions($board));
    }

    public function test_member_without_permission_cannot_move_column(): void
    {
        [$board, $columns] = $this->boardWithColumns();

        $member = User::factory()->create();
        $board->users()->attach($member->id, ['role' => 'member']);

        $this->withoutExceptionHandling();
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);

        Livewire::actingAs($member)
            ->test(Show::class, ['board' => $board])
            ->call('moveColumn', $columns[0]->id, 'right');
    }

    public function test_member_with_edit_column_permission_can_move_column(): void
    {
        [$board, $columns] = $this->boardWithColumns();

        $member = User::factory()->create();
        $board->users()->attach($member->id, ['role' => 'member']);
        $board->memberPermissions()->insert([
            'board_id' => $board->id,
            'user_id' => $member->id,
            'permission' => BoardPermission::EDIT_COLUMN->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Livewire::actingAs($member)
            ->test(Show::class, ['board' => $board])
            ->call('moveColumn', $columns[0]->id, 'right');

        $this->assertSame(['Col 1', 'Col 0', 'Col 2'], $this->positions($board));
    }
}