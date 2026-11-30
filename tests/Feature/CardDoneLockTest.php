<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cartao concluido fica travado: nao edita campos, nao anexa e nao comenta.
 * Reabrir (toggleCardDone) continua liberado para nao prender o cartao.
 */
class CardDoneLockTest extends TestCase
{
    use RefreshDatabase;

    private Board $board;
    private Card $card;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->actingAs($this->admin);

        $this->board = Board::create(['name' => 'B', 'created_by' => $this->admin->id]);
        $this->board->users()->attach($this->admin->id, ['role' => 'admin']);

        $column = Column::create(['board_id' => $this->board->id, 'name' => 'C', 'position' => 0]);
        $this->card = Card::create(['column_id' => $column->id, 'title' => 'T', 'position' => 0]);
    }

    private function done(): void
    {
        $this->card->update(['is_done' => true]);
    }

    private function archived(): void
    {
        $this->card->update(['archived_at' => now()]);
    }

    private function attempt(callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            // o bloqueio pode lancar 403; o efeito no banco e o que importa
        }
    }

    public function test_nao_persiste_edicao_de_cartao_concluido(): void
    {
        $this->done();

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->set('cardTitle', 'Mudou')
            ->set('cardDescription', 'texto novo');

        $this->assertSame('T', $this->card->fresh()->title);
        $this->assertNull($this->card->fresh()->description);
    }

    public function test_nao_cria_comentario_em_cartao_concluido(): void
    {
        $this->done();

        $this->attempt(fn () => Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->set('newComment', 'oi')
            ->call('addComment'));

        $this->assertSame(0, $this->card->comments()->count());
    }

    public function test_nao_anexa_em_cartao_concluido(): void
    {
        Storage::fake('local');
        $this->done();

        $this->attempt(fn () => Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->set('newCardAttachment', UploadedFile::fake()->create('a.pdf', 10))
            ->call('uploadAttachment'));

        $this->assertSame(0, $this->card->attachments()->count());
    }

    public function test_nao_edita_checklist_de_cartao_concluido(): void
    {
        $item = $this->card->checklistItems()->create(['title' => 'A', 'position' => 0]);
        $this->done();

        $this->attempt(fn () => Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('toggleChecklistItem', $item->id));

        $this->assertFalse((bool) $item->fresh()->is_done);
    }

    public function test_ainda_permite_reabrir_o_cartao(): void
    {
        $this->done();

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('toggleCardDone', $this->card->id);

        $this->assertFalse((bool) $this->card->fresh()->is_done);
    }

    public function test_permite_reagir_comentario_em_cartao_concluido(): void
    {
        \Illuminate\Support\Facades\Event::fake([\App\Events\BoardUpdated::class, \App\Events\NotificationReceived::class]);
        \Illuminate\Support\Facades\Notification::fake();

        $outro = User::factory()->create();
        $this->board->users()->attach($outro->id, ['role' => 'member']);
        $comentario = $this->card->comments()->create([
            'user_id' => $outro->id,
            'body' => 'comentario',
        ]);
        $this->done();

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('reactToComment', $comentario->id, '👍');

        $this->assertDatabaseHas('card_comment_reactions', [
            'card_comment_id' => $comentario->id,
            'user_id' => $this->admin->id,
            'emoji' => '👍',
        ]);
    }

    public function test_nao_exclui_anexo_de_cartao_concluido(): void
    {
        $attachment = $this->card->attachments()->create([
            'user_id' => $this->admin->id,
            'original_name' => 'relatorio.pdf',
            'stored_name' => 'relatorio.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ]);
        $this->done();

        $this->attempt(fn () => Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->call('deleteAttachment', $attachment->id));

        $this->assertDatabaseHas('card_attachments', ['id' => $attachment->id]);
    }

    public function test_modal_concluido_ainda_mostra_o_anexo_mas_sem_excluir(): void
    {
        $this->card->attachments()->create([
            'user_id' => $this->admin->id,
            'original_name' => 'relatorio.pdf',
            'stored_name' => 'relatorio.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ]);
        $this->done();

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->assertSee('relatorio.pdf')
            ->assertSee(route('attachments.download', $this->card->attachments()->first()->id))
            ->assertDontSee(__('app.board.attachment_delete'));
    }

    public function test_esconde_o_botao_de_adicionar_vinculados_quando_concluido(): void
    {
        $this->done();

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->assertDontSee(__('app.board.assignment_manage'));
    }

    public function test_modal_mostra_aviso_e_esconde_o_compositor(): void
    {
        $this->done();

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->assertSee(__('app.board.card_done_locked'))
            ->assertSee('anim-pop-in" inert', false)
            ->assertDontSee('new-comment-input');
    }

    public function test_cartao_arquivado_fica_travado_como_o_concluido(): void
    {
        $item = $this->card->checklistItems()->create(['title' => 'A', 'position' => 0]);
        $this->archived();

        $this->attempt(fn () => Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->set('cardTitle', 'Mudou')
            ->set('cardDescription', 'texto novo')
            ->set('newComment', 'oi')
            ->call('addComment')
            ->call('toggleChecklistItem', $item->id));

        $this->assertSame('T', $this->card->fresh()->title);
        $this->assertNull($this->card->fresh()->description);
        $this->assertSame(0, $this->card->comments()->count());
        $this->assertFalse((bool) $item->fresh()->is_done);
    }

    public function test_nao_anexa_em_cartao_arquivado(): void
    {
        Storage::fake('local');
        $this->archived();

        $this->attempt(fn () => Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->set('newCardAttachment', UploadedFile::fake()->create('a.pdf', 10))
            ->call('uploadAttachment'));

        $this->assertSame(0, $this->card->attachments()->count());
    }

    public function test_modal_de_cartao_arquivado_mostra_aviso_e_trava_os_campos(): void
    {
        $this->archived();

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->assertSee(__('app.board.card_archived_locked'))
            ->assertSee('anim-pop-in" inert', false)
            ->assertDontSee('new-comment-input');
    }

    public function test_modal_normal_segue_com_compositor(): void
    {
        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->assertDontSee(__('app.board.card_done_locked'))
            ->assertDontSee('anim-pop-in" inert', false)
            ->assertSee('new-comment-input');
    }
}
