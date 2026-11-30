<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('app.legal.about') }} · {{ config('app.name', 'kartos') }}</title>
        <link rel="icon" type="image/png" sizes="any" href="{{ asset('kanban-favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <script>
            if (localStorage.getItem('kanban.theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-kanban-primary-dark font-sans antialiased">
        <canvas id="matrix-bg" class="pointer-events-none fixed inset-0 h-full w-full" aria-hidden="true"></canvas>

        <div class="relative flex min-h-screen flex-col">
            <header class="relative z-10 flex w-full shrink-0 items-center justify-end px-4 py-3 sm:px-6">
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

            <main class="relative z-10 flex flex-1 items-center justify-center px-6 py-16 sm:px-10">
                <div class="relative flex w-full max-w-5xl flex-col justify-center rounded-3xl border border-white/20 bg-white/15 px-8 pb-24 pt-16 shadow-2xl backdrop-blur-md dark:border-white/10 dark:bg-slate-950/40 sm:px-12 sm:pb-28 sm:pt-20">
                    <div class="grid items-center gap-12 sm:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] sm:gap-0">
                        <div class="flex flex-col items-start sm:pr-14">
                            <img src="{{ asset('kanban-logo.png') }}" alt="{{ config('app.name', 'kartos') }}"
                                 class="h-auto w-[490px] max-w-full">

                            <div class="mx-auto mt-6 w-full max-w-xs border-t border-white/20 pt-3">
                                <p class="text-center text-xs font-normal text-white/50">made with 🤖</p>
                            </div>
                        </div>

                        <div class="hidden h-56 w-px bg-white/20 sm:block"></div>

                        <div class="flex flex-col gap-7 sm:pl-14">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-[2.5px] text-white/50">{{ __('app.legal.about_project') }}</p>
                                <a href="https://github.com/viniciusam1992/kartos" target="_blank" rel="noopener noreferrer"
                                   class="mt-2 inline-block text-lg font-normal tracking-[-0.5px] text-white/90 transition hover:text-white">
                                    github.com/viniciusam1992/kartos
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="absolute inset-x-0 bottom-8 flex justify-center sm:bottom-10">
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                           onclick="if (window.history.length > 1) { window.history.back(); return false; }"
                           class="inline-flex items-center gap-2 text-sm font-medium text-white/55 transition hover:text-white">
                            <i data-lucide="arrow-left" class="size-5"></i>
                            {{ __('app.legal.back') }}
                        </a>
                    </div>
                </div>
            </main>
        </div>

        <script>
            (() => {
                const canvas = document.getElementById('matrix-bg');
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                const chars = 'ΑΒΓΔΕΖΗΘΙΚΛΜΝΞΟΠΡΣΤΥΦΧΨΩαβγδεζηθικλμνξοπρστυφχψω0123456789';
                const size = 18;
                const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
                let streams = [];
                let frame;
                let previous;

                function resize() {
                    const dpr = Math.max(1, window.devicePixelRatio || 1);
                    canvas.width = Math.floor(window.innerWidth * dpr);
                    canvas.height = Math.floor(window.innerHeight * dpr);
                    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                    const rows = Math.ceil(window.innerHeight / size);
                    streams = Array.from({ length: Math.ceil(window.innerWidth / size) }, () => ({
                        drops: Array.from({ length: 3 }, (_, i) => ({
                            y: (i + Math.random()) * rows / 3,
                            start: 0,
                            speed: 3 + Math.random() * 4,
                            length: 12 + Math.floor(Math.random() * 7),
                        })),
                        chars: Array.from({ length: rows + 1 }, () => chars[Math.floor(Math.random() * chars.length)]),
                    }));
                    render(0);
                }

                function render(delta) {
                    ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);
                    const rows = Math.ceil(window.innerHeight / size);
                    ctx.font = `${size}px monospace`;
                    ctx.textBaseline = 'top';
                    ctx.shadowBlur = 0;

                    streams.forEach((stream, column) => {
                        const x = column * size;
                        stream.drops.forEach(drop => {
                            drop.y += drop.speed * delta;
                            if (drop.y - drop.length > rows) {
                                drop.start = drop.y = Math.floor(Math.pow(Math.random(), 2.5) * rows * 0.65);
                                drop.speed = 3 + Math.random() * 4;
                                drop.length = 12 + Math.floor(Math.random() * 7);
                            }

                            const head = Math.floor(drop.y);
                            const from = Math.max(drop.start, head - drop.length + 1, 0);
                            const to = Math.min(head, rows);
                            for (let row = from; row <= to; row++) {
                                if (Math.random() > 0.985) stream.chars[row] = chars[Math.floor(Math.random() * chars.length)];
                                const distance = head - row;
                                const isHead = distance === 0;
                                const opacity = 0.12 * (1 - 0.7 * distance / drop.length);
                                ctx.font = `${isHead ? 'bold ' : ''}${size}px monospace`;
                                ctx.fillStyle = `rgba(148, 163, 184, ${isHead ? Math.max(opacity, 0.22) : opacity})`;
                                ctx.shadowColor = 'rgba(190, 214, 255, 0.35)';
                                ctx.shadowBlur = isHead ? 6 : 0;
                                ctx.fillText(stream.chars[row], x, row * size);
                            }
                        });
                    });
                    ctx.shadowBlur = 0;
                }

                function animate(time) {
                    render(previous === undefined ? 0 : Math.min((time - previous) / 1000, 0.1));
                    previous = time;
                    frame = requestAnimationFrame(animate);
                }

                function motionChanged() {
                    cancelAnimationFrame(frame);
                    previous = undefined;
                    if (!reduced.matches) frame = requestAnimationFrame(animate);
                    else render(0);
                }

                resize();
                window.addEventListener('resize', resize, { passive: true });
                reduced.addEventListener('change', motionChanged);
                motionChanged();
            })();
        </script>

        @livewireScripts
    </body>
</html>
