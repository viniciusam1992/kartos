<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Livewire\Profile;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        RateLimiter::clear('register|127.0.0.1');
    }

    private function registerWith(string $password)
    {
        return Livewire::test(Register::class)
            ->set('name', 'Teste')
            ->set('email', 'novo@example.com')
            ->set('password', $password)
            ->set('passwordConfirmation', $password)
            ->call('register');
    }

    public function test_cadastro_recusa_senha_sem_maiuscula(): void
    {
        $this->registerWith('senha123')->assertHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'novo@example.com']);
    }

    public function test_cadastro_aceita_senha_com_maiuscula_minuscula_e_numero(): void
    {
        $this->registerWith('Senha123')->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'novo@example.com']);
    }

    public function test_perfil_recusa_senha_nova_sem_maiuscula(): void
    {
        $user = User::factory()->create(['password' => Hash::make('atual123')]);

        Livewire::actingAs($user)->test(Profile::class)
            ->set('currentPassword', 'atual123')
            ->set('newPassword', 'senha123')
            ->set('newPasswordConfirmation', 'senha123')
            ->call('updatePassword')
            ->assertHasErrors('newPassword');

        $this->assertTrue(Hash::check('atual123', $user->fresh()->password));
    }

    public function test_perfil_aceita_senha_nova_forte(): void
    {
        $user = User::factory()->create(['password' => Hash::make('atual123')]);

        Livewire::actingAs($user)->test(Profile::class)
            ->set('currentPassword', 'atual123')
            ->set('newPassword', 'Nova1234')
            ->set('newPasswordConfirmation', 'Nova1234')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('Nova1234', $user->fresh()->password));
    }
}
