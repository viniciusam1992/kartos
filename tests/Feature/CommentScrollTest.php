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
 * A lista de comentarios rola para o topo quando chega comentario novo: o meu
 * (comment-added) e o de outra pessoa ou de sistema (comment-received). O
 * comment-received e separado pra nao limpar o rascunho de quem esta digitando.
 */
class CommentScrollTest extends TestCase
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

    public function test_enviar_comentario_dispara_comment_added(): void
    {
        $this->setupCard();

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->set('newComment', 'oi')
            ->call('addComment')
            ->assertDispatched('comment-added');
    }

    public function test_alterar_branch_dispara_comment_received(): void
    {
        $this->setupCard();

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->set('cardBranch', 'feature/x')
            ->assertDispatched('comment-received');
    }

    public function test_comentario_de_outra_pessoa_dispara_comment_received(): void
    {
        $this->setupCard();

        $component = Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id);

        $other = User::factory()->create();
        $this->card->comments()->create(['user_id' => $other->id, 'body' => 'novo']);

        $component->call('onBoardUpdated', ['cardId' => $this->card->id])
            ->assertDispatched('comment-received');
    }

    public function test_atualizacao_sem_comentario_novo_nao_rola(): void
    {
        $this->setupCard();

        $this->card->comments()->create(['user_id' => $this->actor->id, 'body' => 'existente']);

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('onBoardUpdated', ['cardId' => $this->card->id])
            ->assertNotDispatched('comment-received');
    }
}
