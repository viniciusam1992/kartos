<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomSelectRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_with_custom_select_render(): void
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'Select Board', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        Column::create(['board_id' => $board->id, 'name' => 'To Do', 'position' => 0]);

        $this->actingAs($admin)
            ->get(route('boards.show', $board))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('boards.types', $board))
            ->assertOk()
            ->assertSee('select-menu')
            ->assertSee('role="combobox"', false);

        foreach (['members', 'tags', 'systems', 'priorities', 'types'] as $page) {
            $this->actingAs($admin)
                ->get(route("boards.$page", $board))
                ->assertOk();
        }

        $this->actingAs($admin)
            ->get(route('boards.members', $board))
            ->assertOk()
            ->assertSee('size-4 shrink-0 text-kanban-primary', false)
            ->assertSee('size-4 shrink-0 text-slate-500', false);
    }

    public function test_create_card_column_select_is_not_live(): void
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'Select Board', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $column = Column::create(['board_id' => $board->id, 'name' => 'To Do', 'position' => 0]);

        auth()->login($admin);

        // Sem .live a troca de coluna nao dispara request: era o que piscava a tela.
        Livewire::test(Show::class, ['board' => $board])
            ->call('openCreateCard', $column->id)
            ->assertSee("entangle('creatingColumnId')", false)
            ->assertDontSee("entangle('creatingColumnId').live", false);
    }

    public function test_type_color_select_still_updates_live(): void
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'Select Board', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('boards.types', $board))
            ->assertOk()
            ->assertSee("entangle('color').live", false);
    }
}