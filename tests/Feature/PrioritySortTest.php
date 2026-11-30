<?php

namespace Tests\Feature;

use App\Livewire\Board\Priorities;
use App\Models\Board;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PrioritySortTest extends TestCase
{
    use RefreshDatabase;

    private function board(): array
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);

        return [$board, $admin];
    }

    public function test_sort_must_be_at_least_one(): void
    {
        [$board, $admin] = $this->board();

        Livewire::actingAs($admin)
            ->test(Priorities::class, ['board' => $board])
            ->call('openCreateModal')
            ->set('name', 'Baixa')
            ->set('sort', 0)
            ->call('savePriority')
            ->assertHasErrors(['sort']);

        $this->assertDatabaseCount('priorities', 0);

        Livewire::actingAs($admin)
            ->test(Priorities::class, ['board' => $board])
            ->call('openCreateModal')
            ->assertSet('sort', 1)
            ->set('name', 'Baixa')
            ->set('sort', 1)
            ->call('savePriority')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('priorities', ['board_id' => $board->id, 'name' => 'Baixa', 'sort' => 1]);
    }

    public function test_sort_defaults_to_one_on_insert(): void
    {
        [$board] = $this->board();

        DB::table('priorities')->insert([
            'board_id' => $board->id,
            'name' => 'Padrão',
            'color' => '#ef4444',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertDatabaseHas('priorities', ['name' => 'Padrão', 'sort' => 1]);
    }
}
