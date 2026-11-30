<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', ($title ?? null) ? __($title) : config('app.name', 'kartos'))</title>
        <link rel="icon" type="image/png" sizes="any" href="{{ asset('kanban-favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <script>
            // Mesma regra do layout app: antes do CSS, para nao piscar.
            if (localStorage.getItem('kanban.theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-kanban-primary-dark font-sans antialiased">
        <div class="relative flex min-h-screen flex-col overflow-hidden">
            <div class="pointer-events-none absolute -top-32 -right-24 h-96 w-96 rounded-full bg-kanban-primary/25 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-24 h-96 w-96 rounded-full bg-kanban-accent/15 blur-3xl"></div>

            <header class="relative z-20 flex w-full shrink-0 items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <img src="{{ asset('kanban-logo.png') }}" alt="{{ config('app.name', 'kartos') }}" class="h-12 w-auto drop-shadow-lg">
                <div x-data="themeToggle" class="shrink-0">
                    <button type="button"
                            @click="toggle()"
                            class="flex items-center rounded-xl bg-white/10 p-2 text-white/80 transition hover:bg-white/20 hover:text-white"
                            :aria-label="on ? @js(__('app.theme.light')) : @js(__('app.theme.dark'))"
                            :title="on ? @js(__('app.theme.light')) : @js(__('app.theme.dark'))">
                        <i data-lucide="sun" class="size-5" x-show="!on"></i>
                        <i data-lucide="moon" class="size-5" x-show="on"></i>
                    </button>
                </div>
            </header>

            <main class="relative z-10 flex flex-1 items-center justify-center px-4 pb-12 sm:px-8">
                <div class="w-full max-w-sm">
                    @yield('content', $slot ?? '')
                </div>
            </main>

            <footer class="relative z-10 px-4 pb-6 text-center text-xs text-white/50">
                <a href="{{ route('legal.privacy') }}" class="no-underline transition hover:text-white/80">{{ __('app.legal.privacy') }}</a>
                <span class="mx-2">·</span>
                <a href="{{ route('legal.terms') }}" class="no-underline transition hover:text-white/80">{{ __('app.legal.terms') }}</a>
                <span class="mx-2">·</span>
                <a href="{{ route('legal.about') }}" class="no-underline transition hover:text-white/80">{{ __('app.legal.about') }}</a>
            </footer>
        </div>

        @include('partials.toasts')

        @livewireScripts
    </body>
</html>