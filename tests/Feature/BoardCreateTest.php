<?php

namespace Tests\Feature;

use App\Livewire\Board\Index;
use App\Models\Board;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BoardCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_sem_permissao_especial_cria_quadro_e_vira_admin(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('name', 'Meu quadro')
            ->call('createBoard')
            ->assertHasNoErrors();

        $board = Board::where('name', 'Meu quadro')->firstOrFail();

        $this->assertTrue($board->isAdmin($user));
        $this->assertSame(3, $board->columns()->count());
    }
}
