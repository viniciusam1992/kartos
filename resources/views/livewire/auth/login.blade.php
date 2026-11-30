<div class="card auth-card w-full bg-white p-6 shadow-xl sm:p-8">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-900">{{ __('app.auth.login.welcome_back') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('app.auth.login.subtitle') }}</p>
    </div>

    <form wire:submit="login" class="space-y-5">
        @if (session('status'))
            <div class="flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-700" role="status">
                <i data-lucide="circle-check" class="mt-0.5 size-4 shrink-0"></i>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->has('email'))
            <div class="flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-600" role="alert">
                <i data-lucide="alert-circle" class="mt-0.5 size-4 shrink-0"></i>
                <span>{{ $errors->first('email') }}</span>
            </div>
        @endif

        <div>
            <label for="email" class="label">{{ __('app.auth.login.email') }}</label>
            <div class="relative">
                <i data-lucide="mail" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                <input type="email" wire:model="email" id="email"
                       class="input pl-9 @error('email') input-error @enderror"
                       placeholder="you@example.com"
                       autocomplete="username" autofocus required>
            </div>
        </div>

        <div>
            <label for="password" class="label">{{ __('app.auth.login.password') }}</label>
            <div class="relative" x-data="{ show: false }">
                <i data-lucide="lock" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                <input :type="show ? 'text' : 'password'" wire:model="password" id="password"
                       class="input pr-10 pl-9 @error('password') input-error @enderror"
                       placeholder="••••••••"
                       autocomplete="current-password" required>
                <button type="button" tabindex="-1" @click="show = !show" :class="{ 'password-visible': show }"
                        :aria-label="show ? '{{ __('app.auth.login.hide_password') }}' : '{{ __('app.auth.login.show_password') }}'"
                        class="kanban-password-toggle absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer rounded-md p-1 text-slate-400 transition hover:text-slate-600">
                    <i data-lucide="eye" class="size-4"></i>
                    <i data-lucide="eye-off" class="size-4"></i>
                </button>
            </div>
            @error('password') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center justify-between gap-3">
            <label for="remember" class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" wire:model="remember" id="remember"
                       class="size-4 rounded border-slate-300 accent-[#3badbc] focus:ring-2 focus:ring-kanban-primary/30 focus:outline-none">
                {{ __('app.auth.login.remember_me') }}
            </label>

            <a href="{{ route('password.request') }}" class="text-sm font-semibold text-kanban-primary no-underline hover:underline">
                {{ __('app.auth.login.forgot_password') }}
            </a>
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:loading.class="opacity-60"
                class="btn btn-primary btn-lg w-full">
            <span class="inline-flex items-center gap-2">
                <i data-lucide="loader-circle" wire:loading wire:target="login" class="size-4 animate-spin"></i>
                <span wire:loading wire:target="login">{{ __('app.auth.login.signing_in') }}</span>
                <span wire:loading.remove wire:target="login">{{ __('app.auth.login.sign_in') }}</span>
                <i data-lucide="arrow-right" wire:loading.remove wire:target="login" class="size-4"></i>
            </span>
        </button>
    </form>

    <div class="mt-6 border-t border-slate-200 pt-5 text-center">
        <span class="text-sm text-slate-500">{{ __('app.auth.login.no_account') }}</span>
        <a href="{{ route('register') }}" class="font-semibold text-kanban-primary no-underline hover:underline">{{ __('app.auth.login.create_one') }}</a>
    </div>

    <script>
        // Espera a permissao de notificacao ser decidida antes de logar: o navegador
        // fecha o prompt quando a pagina redireciona, entao sem segurar o submit o
        // usuario nunca chegaria a ve-lo. So pergunta se ainda esta em 'default'.
        if (!window.kanbanLoginNotify) {
            window.kanbanLoginNotify = true;
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!form.matches || !form.matches('form[wire\\:submit="login"]') || form.dataset.notifAsked) return;
                if (!('Notification' in window) || Notification.permission !== 'default') return;

                e.preventDefault();
                e.stopImmediatePropagation();
                form.dataset.notifAsked = '1';
                Promise.resolve(Notification.requestPermission()).catch(function () {}).then(function () {
                    // setTimeout: pedir submit em microtask ainda dentro do despacho do
                    // evento original e descartado pelo navegador.
                    setTimeout(function () { form.requestSubmit(); }, 0);
                });
            }, true);
        }
    </script>
</div>