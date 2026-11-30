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
 * Respostas a comentarios: um nivel so, resposta de resposta gruda no raiz.
 */
class CommentReplyTest extends TestCase
{
    use RefreshDatabase;

    private Board $board;
    private Card $card;
    private User $actor;

    private function setupCard(): void
    {
        $this->actor = User::factory()->create();
        $this->actingAs($this->actor);

        $this->board = Board::create(['name' => 'B', 'created_by' => $this->actor->id]);
        $this->board->users()->attach($this->actor->id, ['role' => 'admin']);

        $column = Column::create(['board_id' => $this->board->id, 'name' => 'C', 'position' => 0]);
        $this->card = Card::create(['column_id' => $column->id, 'title' => 'T', 'position' => 0]);
    }

    private function comment(string $body): CardComment
    {
        return $this->card->comments()->create([
            'user_id' => $this->actor->id,
            'body' => $body,
        ]);
    }

    public function test_responde_um_comentario_e_aninha_na_lista(): void
    {
        $this->setupCard();
        $raiz = $this->comment('raiz');

        $component = Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('startReply', $raiz->id)
            ->set('replyComment', 'concordo')
            ->call('addReply');

        $this->assertDatabaseHas('card_comments', [
            'card_id' => $this->card->id,
            'parent_id' => $raiz->id,
            'body' => 'concordo',
        ]);

        $comentarios = $component->get('cardComments');
        $this->assertCount(1, $comentarios);
        $this->assertSame('raiz', $comentarios[0]['body']);
        $this->assertSame('concordo', $comentarios[0]['replies'][0]['body']);
    }

    public function test_resposta_nao_aparece_como_comentario_raiz(): void
    {
        $this->setupCard();
        $raiz = $this->comment('raiz');
        $this->card->comments()->create([
            'user_id' => $this->actor->id,
            'parent_id' => $raiz->id,
            'body' => 'resposta',
        ]);

        $comentarios = Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->get('cardComments');

        $this->assertCount(1, $comentarios);
    }

    public function test_nao_responde_uma_resposta(): void
    {
        $this->setupCard();
        $raiz = $this->comment('raiz');
        $resposta = $this->card->comments()->create([
            'user_id' => $this->actor->id,
            'parent_id' => $raiz->id,
            'body' => 'resposta',
        ]);

        try {
            Livewire::test(Show::class, ['board' => $this->board])
                ->call('openEditCard', $this->card->id)
                ->call('startReply', $resposta->id)
                ->set('replyComment', 'resposta da resposta')
                ->call('addReply');
        } catch (\Throwable $e) {
            // esperado: um nivel so
        }

        $this->assertDatabaseMissing('card_comments', ['body' => 'resposta da resposta']);
    }

    public function test_excluir_o_comentario_raiz_remove_as_respostas(): void
    {
        $this->setupCard();
        $raiz = $this->comment('raiz');
        $this->card->comments()->create([
            'user_id' => $this->actor->id,
            'parent_id' => $raiz->id,
            'body' => 'resposta',
        ]);

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('deleteComment', $raiz->id);

        $this->assertDatabaseCount('card_comments', 0);
    }

    public function test_nao_responde_comentario_de_outro_cartao(): void
    {
        $this->setupCard();
        $outraColuna = Column::create(['board_id' => $this->board->id, 'name' => 'C2', 'position' => 1]);
        $outroCartao = Card::create(['column_id' => $outraColuna->id, 'title' => 'Outro', 'position' => 0]);
        $alheio = $outroCartao->comments()->create([
            'user_id' => $this->actor->id,
            'body' => 'de outro cartao',
        ]);

        try {
            Livewire::test(Show::class, ['board' => $this->board])
                ->call('openEditCard', $this->card->id)
                ->call('startReply', $alheio->id)
                ->set('replyComment', 'nao deveria')
                ->call('addReply');
        } catch (\Throwable $e) {
            // esperado: resposta para cartao alheio e recusada
        }

        $this->assertDatabaseMissing('card_comments', ['body' => 'nao deveria']);
    }

    public function test_broadcast_da_minha_acao_nao_reabre_o_campo_de_resposta(): void
    {
        $this->setupCard();
        $raiz = $this->comment('raiz');

        // Simula o relay que chega em paralelo com o addReply, carregando o
        // snapshot de antes da acao (campo de resposta ainda aberto).
        $component = Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('startReply', $raiz->id)
            ->call('onBoardUpdated', ['cardId' => $this->card->id, 'actorId' => $this->actor->id]);

        $this->assertNull($component->get('replyingToCommentId'));
        $this->assertSame('', $component->get('replyComment'));
    }

    public function test_broadcast_de_outra_pessoa_nao_fecha_o_meu_rascunho(): void
    {
        $this->setupCard();
        $raiz = $this->comment('raiz');
        $outro = User::factory()->create();

        $component = Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('startReply', $raiz->id)
            ->set('replyComment', 'escrevendo')
            ->call('onBoardUpdated', ['cardId' => $this->card->id, 'actorId' => $outro->id]);

        $this->assertSame($raiz->id, $component->get('replyingToCommentId'));
        $this->assertSame('escrevendo', $component->get('replyComment'));
    }

    public function test_cancelar_resposta_limpa_o_rascunho(): void
    {
        $this->setupCard();
        $raiz = $this->comment('raiz');

        $component = Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('startReply', $raiz->id)
            ->set('replyComment', 'texto')
            ->call('cancelReply');

        $this->assertNull($component->get('replyingToCommentId'));
        $this->assertSame('', $component->get('replyComment'));
    }
}
