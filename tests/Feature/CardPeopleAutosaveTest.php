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

/**
 * O autosave do modal so escuta o hook updated(), que nao dispara quando um
 * metodo mexe na propriedade: quem saia da lista sumia da tela e nao ia para
 * o banco. E o relay do broadcast chega com o snapshot de antes da acao, entao
 * o listener precisa repopular as listas do cartao em edicao — sem isso o
 * modal voltava a mostrar quem tinha acabado de sair.
 */
class CardPeopleAutosaveTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Board, 1: Card, 2: User, 3: User}
     */
    private function boardWithCard(): array
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);

        $column = Column::create(['board_id' => $board->id, 'name' => 'C', 'position' => 0]);
        $card = Card::create(['column_id' => $column->id, 'title' => 'Tarefa', 'position' => 0]);

        $dev = User::factory()->create();
        $tester = User::factory()->create();
        $board->users()->attach($dev->id, ['role' => 'member']);
        $board->users()->attach($tester->id, ['role' => 'member']);

        $card->assignees()->attach($dev->id, ['role' => 'developer']);
        $card->testers()->attach($tester->id, ['role' => 'tester']);

        return [$board, $card, $dev, $tester];
    }

    public function test_remover_desenvolvedor_e_testador_grava_no_banco(): void
    {
        [$board, $card, $dev, $tester] = $this->boardWithCard();

        Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->call('removeAssignee', $dev->id)
            ->call('removeTester', $tester->id);

        $this->assertDatabaseMissing('card_user', [
            'card_id' => $card->id, 'user_id' => $dev->id, 'role' => 'developer',
        ]);

        $this->assertDatabaseMissing('card_user', [
            'card_id' => $card->id, 'user_id' => $tester->id, 'role' => 'tester',
        ]);
    }

    public function test_editar_titulo_grava_no_banco(): void
    {
        [$board, $card] = $this->boardWithCard();

        Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->set('cardTitle', 'Titulo novo');

        $this->assertDatabaseHas('cards', ['id' => $card->id, 'title' => 'Titulo novo']);
    }

    public function test_titulo_do_modal_e_live_para_disparar_o_autosave(): void
    {
        [$board, $card] = $this->boardWithCard();

        $html = Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->html();

        // Deixado como wire:model puro, o titulo so via para o banco junto com
        // a proxima acao do modal — ou seja, nunca.
        preg_match('/<input[^>]*id="cardTitle"[^>]*>/', $html, $match);

        $this->assertStringContainsString('wire:model.live.blur="cardTitle"', $match[0] ?? '');
    }

    public function test_adicionar_item_na_checklist_avisa_que_salvou(): void
    {
        [$board, $card] = $this->boardWithCard();

        Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->set('newChecklistItem', 'Item')
            ->call('addChecklistItem')
            ->assertDispatched('card-autosaved');

        $this->assertDatabaseHas('card_checklist_items', [
            'card_id' => $card->id, 'title' => 'Item',
        ]);
    }

    public function test_relay_do_broadcast_repopula_as_listas_do_cartao_em_edicao(): void    {
        [$board, $card, $dev] = $this->boardWithCard();

        $component = Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id);

        // O relay chega com o snapshot de antes da acao: o dev ainda aparece
        // na lista, embora ja tenha saido do banco.
        $card->assignees()->detach($dev->id);

        $component->call('onBoardUpdated', ['cardId' => $card->id]);

        $this->assertSame([], $component->get('cardAssignees'));
    }
}
