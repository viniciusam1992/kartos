<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\CardComment;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * O relay do broadcast chega com o snapshot de antes da acao que o disparou.
 * Se o usuario acabou de confirmar a edicao de um item da checklist ou de um
 * comentario, esse snapshot ainda diz que ele esta em edicao e o input volta
 * a aparecer vazio no lugar do texto.
 */
class CardEditModeRelayTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Board, 1: Card, 2: User}
     */
    private function boardWithCard(): array
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);

        $column = Column::create(['board_id' => $board->id, 'name' => 'C', 'position' => 0]);
        $card = Card::create(['column_id' => $column->id, 'title' => 'Tarefa', 'position' => 0]);

        return [$board, $card, $admin];
    }

    public function test_relay_nao_reabre_a_edicao_de_item_da_checklist_confirmada(): void
    {
        [$board, $card] = $this->boardWithCard();

        $item = $card->checklistItems()->create(['title' => 'Item', 'position' => 0]);

        $component = Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->call('startEditChecklistItem', $item->id)
            ->set('editingChecklistItemBody', 'Item novo')
            ->call('updateChecklistItem');

        $this->assertDatabaseHas('card_checklist_items', [
            'id' => $item->id, 'title' => 'Item novo',
        ]);

        // O relay chega com o snapshot de antes da confirmacao.
        $component->set('editingChecklistItemId', $item->id)
            ->set('editingChecklistItemBody', 'Item novo')
            ->call('onBoardUpdated', ['cardId' => $card->id]);

        $this->assertNull($component->get('editingChecklistItemId'));
    }

    public function test_relay_nao_reabre_a_edicao_de_comentario_confirmada(): void
    {
        [$board, $card, $admin] = $this->boardWithCard();

        $comment = CardComment::create([
            'card_id' => $card->id,
            'user_id' => $admin->id,
            'body' => 'Comentario',
        ]);

        $component = Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->call('startEditComment', $comment->id)
            ->set('editingCommentBody', 'Comentario novo')
            ->call('updateComment', $comment->id);

        $this->assertDatabaseHas('card_comments', [
            'id' => $comment->id, 'body' => 'Comentario novo',
        ]);

        $component->set('editingCommentId', $comment->id)
            ->set('editingCommentBody', 'Comentario novo')
            ->call('onBoardUpdated', ['cardId' => $card->id]);

        $this->assertNull($component->get('editingCommentId'));
    }

    public function test_relay_mantem_a_edicao_aberta_quando_o_usuario_ainda_digita(): void
    {
        [$board, $card] = $this->boardWithCard();

        $item = $card->checklistItems()->create(['title' => 'Item', 'position' => 0]);

        $component = Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->call('startEditChecklistItem', $item->id)
            ->set('editingChecklistItemBody', 'Item ainda digitando')
            ->call('onBoardUpdated', ['cardId' => $card->id]);

        $this->assertSame($item->id, $component->get('editingChecklistItemId'));
    }
}
