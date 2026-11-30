@extends('layouts.guest')

@section('title', __('app.verification.title'))

@section('content')
    <div class="card auth-card w-full bg-white p-6 text-center shadow-xl sm:p-8">
        <div class="mx-auto mb-5 flex size-12 items-center justify-center rounded-full bg-kanban-primary-light text-kanban-primary">
            <i data-lucide="mail" class="size-6"></i>
        </div>

        <h2 class="text-2xl font-bold text-slate-900">{{ __('app.verification.title') }}</h2>
        <p class="mt-2 text-sm text-slate-500">{{ __('app.verification.notice') }}</p>

        @if (session('status') === 'verification-link-sent')
            <script>
                document.addEventListener('alpine:initialized', () => {
                    window.dispatchEvent(new CustomEvent('toast', {
                        detail: { type: 'success', message: @js(__('app.verification.sent')) }
                    }));
                }, { once: true });
            </script>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="mt-6 flex justify-center">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">{{ __('app.verification.resend') }}</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-4 flex justify-center">
            @csrf
            <button type="submit" class="text-sm font-medium text-slate-500 underline hover:text-red-600">
                {{ __('app.nav.log_out') }}
            </button>
        </form>
    </div>
@endsection
