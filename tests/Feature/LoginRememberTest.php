<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class LoginRememberTest extends TestCase
{
    use RefreshDatabase;

    private function hasRecallerCookie(): bool
    {
        foreach (app('cookie')->getQueuedCookies() as $cookie) {
            if (str_starts_with($cookie->getName(), 'remember_')) {
                return true;
            }
        }

        return false;
    }

    public function test_remember_me_persists_the_token_and_queues_the_recaller_cookie(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123'), 'remember_token' => null]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret123')
            ->set('remember', true)
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->remember_token);
        $this->assertTrue($this->hasRecallerCookie());
    }

    public function test_without_remember_me_no_token_nor_cookie_is_set(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123'), 'remember_token' => null]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret123')
            ->set('remember', false)
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertNull($user->fresh()->remember_token);
        $this->assertFalse($this->hasRecallerCookie());
    }
}
