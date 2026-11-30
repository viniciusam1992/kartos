<div class="card auth-card w-full bg-white p-6 shadow-xl sm:p-8">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-900">{{ __('app.auth.register.title') }}</h2>
    </div>

    <form wire:submit="register" class="space-y-5" x-data="{ password: @js($password) }">
        <p class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-center text-xs leading-relaxed text-slate-500">
            {{ __('app.legal.consent_prefix') }}
            <a href="{{ route('legal.terms') }}" class="font-semibold text-kanban-primary no-underline hover:underline">{{ __('app.legal.terms') }}</a>
            {{ __('app.legal.consent_and') }}
            <a href="{{ route('legal.privacy') }}" class="font-semibold text-kanban-primary no-underline hover:underline">{{ __('app.legal.privacy') }}</a>.
        </p>

        <div>
            <label for="name" class="label">{{ __('app.auth.register.full_name') }}</label>
            <div class="relative">
                <i data-lucide="user" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                <input type="text" wire:model="name" id="name"
                       class="input pl-9 @error('name') input-error @enderror"
                       placeholder="{{ __('app.auth.register.name_placeholder') }}"
                       autocomplete="name" required autofocus>
            </div>
            @error('name') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="label">{{ __('app.auth.register.email') }}</label>
            <div class="relative">
                <i data-lucide="mail" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                <input type="email" wire:model="email" id="email"
                       class="input pl-9 @error('email') input-error @enderror"
                       placeholder="{{ __('app.auth.register.email_placeholder') }}"
                       autocomplete="username" required>
            </div>
            @error('email') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="label">{{ __('app.auth.register.password') }}</label>
            <div class="relative" x-data="{ show: false }">
                <i data-lucide="lock" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                <input :type="show ? 'text' : 'password'" wire:model="password" id="password"
                       x-on:input="password = $event.target.value"
                       class="input pr-10 pl-9 @error('password') input-error @enderror"
                       placeholder="{{ __('app.auth.register.password_placeholder') }}"
                       autocomplete="new-password" required>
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
            <label for="passwordConfirmation" class="label">{{ __('app.auth.register.confirm_password') }}</label>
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
                <i data-lucide="loader-circle" wire:loading wire:target="register" class="size-4 animate-spin"></i>
                <span wire:loading wire:target="register">{{ __('app.auth.register.creating_account') }}</span>
                <span wire:loading.remove wire:target="register">{{ __('app.auth.register.create_account') }}</span>
                <i data-lucide="arrow-right" wire:loading.remove wire:target="register" class="size-4"></i>
            </span>
        </button>
    </form>

    <div class="mt-6 border-t border-slate-200 pt-5 text-center">
        <span class="text-sm text-slate-500">{{ __('app.auth.register.has_account') }}</span>
        <a href="{{ route('login') }}" class="font-semibold text-kanban-primary no-underline hover:underline">{{ __('app.auth.register.sign_in') }}</a>
    </div>
</div>