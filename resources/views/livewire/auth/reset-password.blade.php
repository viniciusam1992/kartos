<div class="card auth-card w-full bg-white p-6 shadow-xl sm:p-8">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-900">{{ __('app.auth.reset.title') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('app.auth.reset.subtitle') }}</p>
    </div>

    @if ($errors->has('email'))
        <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-600" role="alert">
            <i data-lucide="alert-circle" class="mt-0.5 size-4 shrink-0"></i>
            <span>{{ $errors->first('email') }}</span>
        </div>
    @endif

    <form wire:submit="resetPassword" class="space-y-5" x-data="{ password: @js($password) }">
        <div>
            <label for="email" class="label">{{ __('app.auth.reset.email') }}</label>
            <div class="relative">
                <i data-lucide="mail" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                <input type="email" wire:model="email" id="email"
                       class="input pl-9 @error('email') input-error @enderror"
                       placeholder="you@example.com"
                       autocomplete="username" required>
            </div>
        </div>

        <div>
            <label for="password" class="label">{{ __('app.auth.reset.password') }}</label>
            <div class="relative" x-data="{ show: false }">
                <i data-lucide="lock" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                <input :type="show ? 'text' : 'password'" wire:model="password" id="password"
                       x-on:input="password = $event.target.value"
                       class="input pr-10 pl-9 @error('password') input-error @enderror"
                       placeholder="{{ __('app.auth.register.password_placeholder') }}"
                       autocomplete="new-password" autofocus required>
                <button type="button" tabindex="-1" @click="show = !show" :class="{ 'password-visible': show }"
                        :aria-label="show ? '{{ __('app.auth.login.hide_password') }}' : '{{ __('app.auth.login.show_password') }}'"
                        class="kanban-password-toggle absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer rounded-md p-1 text-slate-400 transition hover:text-slate-600">
                    <i data-lucide="eye" class="size-4"></i>
                    <i data-lucide="eye-off" class="size-4"></i>
                </button>
            </div>
            @error('password') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="passwordConfirmation" class="label">{{ __('app.auth.reset.confirm_password') }}</label>
            <div class="relative" x-data="{ show: false }">
                <i data-lucide="lock" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                <input :type="show ? 'text' : 'password'" wire:model="passwordConfirmation" id="passwordConfirmation"
                       class="input pr-10 pl-9 @error('passwordConfirmation') input-error @enderror"
                       placeholder="{{ __('app.auth.register.confirm_placeholder') }}"
                       autocomplete="new-password" required>
                <button type="button" tabindex="-1" @click="show = !show" :class="{ 'password-visible': show }"
                        :aria-label="show ? '{{ __('app.auth.login.hide_password') }}' : '{{ __('app.auth.login.show_password') }}'"
                        class="kanban-password-toggle absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer rounded-md p-1 text-slate-400 transition hover:text-slate-600">
                    <i data-lucide="eye" class="size-4"></i>
                    <i data-lucide="eye-off" class="size-4"></i>
                </button>
            </div>
            @error('passwordConfirmation') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
        </div>

        <x-password-rules />

        <button type="submit" wire:loading.attr="disabled" wire:loading.class="opacity-60"
                class="btn btn-primary btn-lg w-full">
            <span class="inline-flex items-center gap-2">
                <i data-lucide="loader-circle" wire:loading wire:target="resetPassword" class="size-4 animate-spin"></i>
                <span wire:loading wire:target="resetPassword">{{ __('app.auth.reset.saving') }}</span>
                <span wire:loading.remove wire:target="resetPassword">{{ __('app.auth.reset.save') }}</span>
                <i data-lucide="arrow-right" wire:loading.remove wire:target="resetPassword" class="size-4"></i>
            </span>
        </button>
    </form>

    <div class="mt-6 border-t border-slate-200 pt-5 text-center">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-kanban-primary no-underline hover:underline">
            <i data-lucide="arrow-left" class="size-4"></i>
            {{ __('app.auth.forgot.back_to_login') }}
        </a>
    </div>
</div>
