<?php

namespace App\Providers;

use App\Models\CardAttachment;
use App\Models\CardComment;
use App\Policies\CardPolicy;
use App\Support\Vite;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Vite as FrameworkVite;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Sobrescreve o Vite do framework: o hot file aponta para
        // localhost:5180 e os assets precisam seguir o host da requisicao.
        $this->app->singleton(FrameworkVite::class, Vite::class);
    }

    public function boot(): void
    {
        Gate::policy(CardComment::class, CardPolicy::class);
        Gate::policy(CardAttachment::class, CardPolicy::class);

        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers());

        Carbon::setLocale(config('app.locale'));

        // URL do storage pelo host da requisicao: sem isto, avatares, wallpapers
        // e anexos apontam para APP_URL (localhost) e quebram ao acessar por IP.
        if (! $this->app->runningInConsole()) {
            config(['filesystems.disks.public.url' => request()->getSchemeAndHttpHost().'/storage']);
        }

        VerifyEmail::toMailUsing(function ($notifiable, string $url) {
            return (new MailMessage)
                ->subject(__('Verify your email address'))
                ->line(__('Please click the button below to verify your email address.'))
                ->action(__('Verify Email Address'), $url)
                ->line(__('If you did not create an account, no further action is required.'))
                // O template so cai no "Atenciosamente, kartos" quando a saudacao esta vazia.
                ->salutation(' ');
        });

        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject(__('app.auth.reset_email.subject'))
                ->greeting(__('app.auth.reset_email.greeting'))
                ->line(__('app.auth.reset_email.intro'))
                ->action(__('app.auth.reset_email.action'), $url)
                ->line(__('app.auth.reset_email.expire', ['count' => config('auth.passwords.users.expire', 60)]))
                ->line(__('app.auth.reset_email.outro'))
                ->salutation(__('app.auth.reset_email.salutation'));
        });
    }
}
