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
 * O compositor de comentario e a unica caixa de texto do app que cresce com o
 * rascunho, e o calculo mora dentro de um atributo HTML entre aspas duplas
 * (rows="{{ ... }}"). Se a expressao quebrar, a caixa cai de volta em 3
 * linhas sem erro nenhum -- por isso este teste.
 */
class CommentComposerTest extends TestCase
{
    use RefreshDatabase;

    private function composer(string $draft = ''): string
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $column = Column::create(['board_id' => $board->id, 'name' => 'C', 'position' => 0]);
        $card = Card::create(['column_id' => $column->id, 'title' => 'T', 'position' => 0]);

        return Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->set('newComment', $draft)
            ->html();
    }

    public function test_rascunho_vazio_usa_o_minimo_de_tres_linhas(): void
    {
        $this->assertStringContainsString('rows="3"', $this->composer());
    }

    public function test_rascunho_de_uma_linha_continua_com_o_minimo(): void
    {
        $this->assertStringContainsString('rows="3"', $this->composer('uma linha so'));
    }

    public function test_rascunho_de_sete_linhas_cresce_a_caixa(): void
    {
        $this->assertStringContainsString('rows="7"', $this->composer(implode("\n", range(1, 7))));
    }

    public function test_contador_renderiza(): void
    {
        $html = $this->composer('oi');

        // reusa chars_left, igual a descricao e o editor de editar
        $this->assertStringContainsString(__('app.board.chars_left'), $html);
        $this->assertStringContainsString('remaining.toLocaleString', $html);
    }

    public function test_enviar_e_protegido_por_rascunho_e_por_request_em_voo(): void
    {
        $html = $this->composer();

        // :disabled nao protege o Ctrl+Enter, que tambem passa por draft.trim()
        $this->assertStringContainsString(':disabled="! draft.trim()"', $html);
        $this->assertStringContainsString('@keydown.ctrl.enter.prevent="if (draft.trim()) $wire.addComment()"', $html);
        $this->assertStringContainsString('wire:loading.attr="disabled"', $html);
    }

    public function test_escape_fecha_mesmo_com_texto_escrito(): void
    {
        $html = $this->composer('texto que nao deve ser perdido');

        $this->assertStringContainsString('@keydown.escape="composing = false"', $html);
    }

    public function test_editar_comentario_usa_o_input_comum_e_nao_um_bg_white(): void
    {
        $html = $this->composer();

        // bg-white com text-slate-700 invertia para caixa branca e texto
        // quase branco no dark
        $this->assertStringNotContainsString('bg-white px-3 py-2 text-sm text-slate-700 outline-none', $html);
    }

    public function test_contadores_de_comentario_e_anexo_usam_a_pill_do_cartao(): void
    {
        $html = $this->composer();

        // O ad-hoc `bg-slate-200/70` nao casava com a .card-meta-pill que o
        // board ja usa no cartao, e no dark a pill sumia no painel.
        $this->assertStringNotContainsString('bg-slate-200/70 px-2 py-0.5', $html);
        $this->assertStringContainsString('card-meta-pill ml-auto', $html);
    }
}
