<?php

namespace Tests\Feature;

use App\Livewire\Profile;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_nao_verificado_e_redirecionado(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_usuario_verificado_acessa_o_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_link_de_verificacao_marca_o_email(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_reenvio_exibe_mensagem_como_toast(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'));

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('auth-card')
            ->assertSee('text-center')
            ->assertSee('alpine:initialized')
            ->assertSee("new CustomEvent('toast'", false)
            ->assertSee(__('app.verification.sent'), false)
            ->assertDontSee('bg-emerald-50');
    }

    public function test_email_de_verificacao_em_portugues(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $user->sendEmailVerificationNotification();

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user) {
            $mail = $notification->toMail($user);

            $this->assertSame('Verifique seu endereço de e-mail', $mail->subject);
            $this->assertContains('Clique no botão abaixo para verificar seu endereço de e-mail.', $mail->introLines);
            $this->assertSame('Verificar endereço de e-mail', $mail->actionText);
            $this->assertContains('Se você não criou uma conta, nenhuma ação é necessária.', $mail->outroLines);
            $html = (string) $mail->render();
            $this->assertStringContainsString('Todos os direitos reservados.', $html);
            $this->assertStringNotContainsString('Atenciosamente', $html);

            return true;
        });
    }

    public function test_troca_de_email_exige_nova_verificacao(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Profile::class)
            ->set('email', 'novo@example.com')
            ->set('emailPassword', 'password')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
