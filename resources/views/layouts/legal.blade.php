<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') · {{ config('app.name', 'kartos') }}</title>
        <link rel="icon" type="image/png" sizes="any" href="{{ asset('kanban-favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <script>
            if (localStorage.getItem('kanban.theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-kanban-primary-dark font-sans antialiased">
        <div class="relative flex min-h-screen flex-col overflow-hidden">
            <div class="pointer-events-none absolute -top-32 -right-24 h-96 w-96 rounded-full bg-kanban-primary/25 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-24 h-96 w-96 rounded-full bg-kanban-accent/15 blur-3xl"></div>

            <header class="relative z-20 flex w-full shrink-0 items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="shrink-0">
                    <img src="{{ asset('kanban-logo.png') }}" alt="{{ config('app.name', 'kartos') }}" class="h-12 w-auto drop-shadow-lg">
                </a>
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

            <main class="relative z-10 flex flex-1 justify-center px-4 pb-12 sm:px-8">
                <article class="h-fit w-full max-w-3xl rounded-2xl bg-white p-6 shadow-xl sm:p-10">
                    <header class="mb-6 border-b border-slate-100 pb-5">
                        <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">@yield('title')</h1>
                        <p class="mt-2 text-sm text-slate-500">{{ __('app.legal.updated') }}: 10 de novembro de 2026</p>
                    </header>

                    <div class="prose prose-slate max-w-none prose-headings:font-bold prose-headings:text-slate-900 prose-p:text-slate-600 prose-li:text-slate-600 prose-a:text-kanban-primary">
                        @yield('content')
                    </div>

                    <footer class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5 text-sm">
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                           onclick="if (window.history.length > 1) { window.history.back(); return false; }"
                           class="inline-flex items-center gap-1.5 font-semibold text-kanban-primary no-underline hover:underline">
                            <i data-lucide="arrow-left" class="size-4"></i>
                            {{ __('app.legal.back') }}
                        </a>
                        <span class="text-slate-400">
                            <a href="{{ route('legal.privacy') }}" class="no-underline hover:underline">{{ __('app.legal.privacy') }}</a>
                            <span class="mx-1">·</span>
                            <a href="{{ route('legal.terms') }}" class="no-underline hover:underline">{{ __('app.legal.terms') }}</a>
                            <span class="mx-1">·</span>
                            <a href="{{ route('legal.about') }}" class="no-underline hover:underline">{{ __('app.legal.about') }}</a>
                        </span>
                    </footer>
                </article>
            </main>
        </div>

        @include('partials.toasts')

        @livewireScripts
    </body>
</html>
