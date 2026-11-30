<div class="card auth-card w-full bg-white p-6 shadow-xl sm:p-8">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-900">{{ __('app.auth.forgot.title') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('app.auth.forgot.subtitle') }}</p>
    </div>

    @if ($status)
        <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-700" role="status">
            <i data-lucide="circle-check" class="mt-0.5 size-4 shrink-0"></i>
            <span>{{ $status }}</span>
        </div>
    @endif

    <form wire:submit="sendResetLink" class="space-y-5">
        <div>
            <label for="email" class="label">{{ __('app.auth.forgot.email') }}</label>
            <div class="relative">
                <i data-lucide="mail" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                <input type="email" wire:model="email" id="email"
                       class="input pl-9 @error('email') input-error @enderror"
                       placeholder="you@example.com"
                       autocomplete="username" autofocus required>
            </div>
            @error('email') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:loading.class="opacity-60"
                class="btn btn-primary btn-lg w-full">
            <span class="inline-flex items-center gap-2">
                <i data-lucide="loader-circle" wire:loading wire:target="sendResetLink" class="size-4 animate-spin"></i>
                <span wire:loading wire:target="sendResetLink">{{ __('app.auth.forgot.sending') }}</span>
                <span wire:loading.remove wire:target="sendResetLink">{{ __('app.auth.forgot.send') }}</span>
                <i data-lucide="arrow-right" wire:loading.remove wire:target="sendResetLink" class="size-4"></i>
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
