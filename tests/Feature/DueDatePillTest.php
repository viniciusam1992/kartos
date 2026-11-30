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
 * A pill de entrega so fica vermelha (date-pill-late) a partir do dia
 * seguinte ao vencimento: entregar hoje ainda nao conta como atrasado.
 */
class DueDatePillTest extends TestCase
{
    use RefreshDatabase;

    private Board $board;
    private Card $card;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $this->board->users()->attach($admin->id, ['role' => 'admin']);

        $column = Column::create(['board_id' => $this->board->id, 'name' => 'C', 'position' => 0]);
        $this->card = Card::create(['column_id' => $column->id, 'title' => 'T', 'position' => 0]);
    }

    public function test_entrega_hoje_nao_fica_vermelha(): void
    {
        $this->card->update(['due_date' => today()]);

        Livewire::test(Show::class, ['board' => $this->board])
            ->assertDontSee('date-pill-late');
    }

    public function test_entrega_atrasada_fica_vermelha(): void
    {
        $this->card->update(['due_date' => today()->subDay()]);

        Livewire::test(Show::class, ['board' => $this->board])
            ->assertSee('date-pill-late');
    }

    public function test_entrega_atrasada_nao_fica_vermelha_se_concluida(): void
    {
        $this->card->update(['due_date' => today()->subDay(), 'is_done' => true]);

        Livewire::test(Show::class, ['board' => $this->board])
            ->assertDontSee('date-pill-late');
    }

    public function test_modal_marca_data_vermelha_quando_atrasada(): void
    {
        $this->card->update(['due_date' => today()->subDay()]);

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->assertSee('overdue: true');
    }

    public function test_modal_nao_marca_data_vermelha_em_cartao_concluido(): void
    {
        $this->card->update(['due_date' => today()->subDay(), 'is_done' => true]);

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->assertDontSee('overdue: true');
    }
}
