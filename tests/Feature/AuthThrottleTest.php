<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class AuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        RateLimiter::clear('login|127.0.0.1');
        RateLimiter::clear('blocked@example.com|127.0.0.1');
        RateLimiter::clear('register|127.0.0.1');
    }

    public function test_login_bloqueia_apos_cinco_tentativas(): void
    {
        User::factory()->create([
            'email' => 'blocked@example.com',
            'password' => Hash::make('segredo123'),
        ]);

        $component = Livewire::test(Login::class)
            ->set('email', 'blocked@example.com')
            ->set('password', 'errada');

        for ($i = 0; $i < 5; $i++) {
            $component->call('login');
        }

        $component->call('login');

        $this->assertStringContainsString('Muitas tentativas', $component->errors()->first('email'));
        $this->assertGuest();
    }

    public function test_registro_bloqueia_apos_cinco_tentativas(): void
    {
        $component = Livewire::test(Register::class)
            ->set('name', 'Teste')
            ->set('password', 'segredo123')
            ->set('passwordConfirmation', 'segredo123');

        for ($i = 0; $i < 5; $i++) {
            $component->set('email', "novo{$i}@example.com")->call('register');
        }

        $component->set('email', 'sexto@example.com')->call('register');

        $this->assertStringContainsString('Muitas tentativas', $component->errors()->first('email'));
        $this->assertDatabaseMissing('users', ['email' => 'sexto@example.com']);
    }
}
