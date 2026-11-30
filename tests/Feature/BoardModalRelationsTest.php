<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * O board e re-hidratado do banco a cada request do Livewire, sem as relacoes
 * do mount(). Se um fluxo de modal nao repovoar essas relacoes, a view busca
 * assignees/testers/tags/system/priority/type/checklist preguiçosamente e o
 * custo cresce com o numero de cartoes — era o que deixava abrir e fechar
 * modal lento. Este teste falha se isso voltar.
 */
class BoardModalRelationsTest extends TestCase
{
    use RefreshDatabase;

    private function board(): Board
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);

        $columns = collect();
        foreach (range(0, 2) as $i) {
            $columns->push(Column::create(['board_id' => $board->id, 'name' => "C{$i}", 'position' => $i]));
        }
        foreach ($columns as $column) {
            foreach (range(1, 5) as $k) {
                Card::create(['column_id' => $column->id, 'title' => "C{$k}", 'position' => $k]);
            }
        }

        return $board->fresh();
    }

    public function test_abrir_e_fechar_modais_nao_dispara_consulta_por_cartao(): void
    {
        $violations = [];

        Model::handleLazyLoadingViolationUsing(function ($model, $relation) use (&$violations) {
            $violations[] = class_basename($model).'::'.$relation;
        });
        Model::preventLazyLoading();

        $board = $this->board();
        $card = Card::first();
        $column = Column::first();

        $component = Livewire::test(Show::class, ['board' => $board]);

        // Cada par e uma ida e volta do Livewire, e o board volta do banco sem
        // relacao nenhuma entre elas — e exatamente ai que o N+1 nascia.
        $component->call('openEditCard', $card->id)
            ->call('closeCardModal')
            ->call('openCreateCard', $column->id)
            ->call('closeCardModal')
            ->call('openCreateListModal')
            ->call('closeListModal');

        $this->assertSame([], array_values(array_unique($violations)));
    }

    public function test_abrir_cartao_com_island_manda_so_o_fragmento_do_modal(): void
    {
        $board = $this->board();
        $card = Card::first();

        $component = Livewire::test(Show::class, ['board' => $board]);

        // E o que o clique no cartao manda: a acao com metadata de island. A
        // resposta nao deve trazer o componente inteiro (board, outros modais).
        $component->update(calls: [[
            'method' => 'openEditCard',
            'params' => [$card->id],
            'path' => '',
            'metadata' => ['island' => ['name' => 'cardModal', 'mode' => 'morph']],
        ]]);

        $effects = $component->effects;

        $this->assertArrayNotHasKey('html', $effects);

        $fragment = $effects['islandFragments'][0] ?? '';

        $this->assertStringContainsString('id="cardTitle"', $fragment);
        $this->assertStringNotContainsString('kanban-board', $fragment);
        $this->assertSame($card->id, $component->get('editingCardId'));
    }
}
