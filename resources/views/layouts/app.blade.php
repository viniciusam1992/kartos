<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ !empty($title) ? __($title) : config('app.name', 'kartos') }}</title>
        <link rel="icon" type="image/png" sizes="any" href="{{ asset('kanban-favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <script>
            // Antes do CSS para nao piscar: sem isto a pagina renderiza clara e
            // so escurece depois do primeiro paint. Ausente = light, que e o
            // padrao de primeira visita.
            if (localStorage.getItem('kanban.theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
            if (localStorage.getItem('kanban.compactCards') === '1') {
                document.documentElement.classList.add('compact-cards');
            }
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
        @livewireStyles
    </head>
    <body data-user-id="{{ auth()->id() }}" class="flex min-h-dvh flex-col bg-slate-100">
        <nav class="relative bg-kanban-primary-dark shadow-md shadow-kanban-primary-dark/40">
            <div class="navbar-brand-line absolute inset-x-0 top-0"></div>
            <div class="flex w-full items-center justify-between gap-2 px-3 py-2.5 sm:gap-4 sm:px-6 sm:py-3">
                <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center no-underline">
                    <img src="{{ asset('kanban-logo.png') }}" width="1970" height="581" alt="{{ config('app.name', 'kartos') }}" class="h-8 w-auto drop-shadow-[0_2px_8px_rgba(0,0,0,0.35)] sm:h-9">
                </a>

                @auth
                    <ul class="flex items-center gap-1">
                        <li>
                            <a href="{{ route('dashboard') }}"
                               class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}"
                               aria-label="{{ __('app.nav.boards') }}">
                                <i data-lucide="layout-grid" class="size-4"></i>
                                <span class="hidden sm:inline">{{ __('app.nav.boards') }}</span>
                            </a>
                        </li>

                        <li x-data="themeToggle">
                            <button type="button"
                                    @click="toggle()"
                                    class="flex items-center gap-2 rounded-xl px-2 py-1.5 text-white/80 transition hover:bg-white/10 hover:text-white sm:px-2.5"
                                    :aria-label="on ? @js(__('app.theme.light')) : @js(__('app.theme.dark'))"
                                    :title="on ? @js(__('app.theme.light')) : @js(__('app.theme.dark'))">
                                <i data-lucide="sun" class="size-4" x-show="!on"></i>
                                <i data-lucide="moon" class="size-4" x-show="on"></i>
                            </button>
                        </li>

                        <li>
                            @livewire('notifications.bell')
                        </li>

                        <li class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button"
                                    @click="open = !open"
                                    class="flex items-center gap-2 rounded-xl px-1.5 py-1.5 transition hover:bg-white/10 sm:px-2.5"
                                    x-bind:class="open ? 'bg-white/10' : ''"
                                    aria-expanded="false"
                                    :aria-expanded="open.toString()">
                                <x-avatar :user="auth()->user()" size="h-8 w-8" text-size="text-[0.72rem]" variant="dark" />
                                <span class="hidden text-sm font-medium text-white sm:inline">{{ auth()->user()->name }}</span>
                                <i data-lucide="chevron-down" class="hidden size-3.5 text-white/70 transition-transform duration-200 sm:block" x-bind:class="open ? 'rotate-180' : ''"></i>
                            </button>

                            <div x-show="open" x-cloak
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 @click="open = false"
                                 class="absolute right-0 z-40 mt-3 w-64 overflow-hidden rounded-2xl border border-white/10 bg-white shadow-kanban-float">
                                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50 px-4 py-3.5">
                                    <x-avatar :user="auth()->user()" size="h-10 w-10" text-size="text-xs" variant="dark" />
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                                    </div>
                                </div>
                                <div class="p-1.5">
                                    <a href="{{ route('users.show', auth()->user()) }}"
                                       class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                        <i data-lucide="activity" class="size-4"></i>
                                        {{ __('app.nav.my_activity') }}
                                    </a>
                                    <a href="{{ route('profile') }}"
                                       class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                        <i data-lucide="user-circle" class="size-4"></i>
                                        {{ __('app.nav.profile') }}
                                    </a>
                                    <a href="{{ route('legal.about') }}"
                                       class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                        <i data-lucide="info" class="size-4"></i>
                                        {{ __('app.legal.about') }}
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit"
                                                class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-600">
                                            <i data-lucide="log-out" class="size-4"></i>
                                            {{ __('app.nav.log_out') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    </ul>
                @endauth
            </div>
        </nav>

        <main class="flex w-full flex-1 flex-col px-4 py-8 sm:px-6 min-h-0">
            {{ $slot }}
        </main>

        {{-- Toasts --}}
        @include('partials.toasts')

        {{-- Confirm dialog --}}
        <div x-data="confirmDialog"
             x-on:confirm-ask.window="ask($event.detail)"
             x-show="open" x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             data-confirm-title="{{ __('app.confirm.title') }}"
             data-confirm-label="{{ __('app.confirm.confirm') }}"
             data-cancel-label="{{ __('app.confirm.cancel') }}"
             class="fixed inset-0 z-[2200] flex items-center justify-center p-4"
             role="dialog" aria-modal="true" aria-labelledby="confirm-dialog-title">
            <div class="modal-backdrop" @click="cancel()"></div>
            <div class="relative w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-6 shadow-kanban-float"
                 @keydown.escape.window="cancel()">
                <div class="flex items-start gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-50">
                        <i data-lucide="alert-triangle" class="size-5 text-red-500"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 id="confirm-dialog-title" class="text-base font-semibold text-[var(--kanban-ink)]" x-text="title"></h3>
                        <p class="mt-1 text-sm leading-5 text-slate-500" x-text="message"></p>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn btn-outline btn-sm" x-ref="cancelBtn" @click="cancel()" x-text="cancelLabel"></button>
                    <button type="button" class="btn btn-danger btn-sm" @click="confirmAction()" x-text="confirmLabel"></button>
                </div>
            </div>
        </div>

        {{-- Notification blocker --}}
        @auth
        <div x-data="{
            blocked: false,
            denied: false,
            requesting: false,
            init() {
                this.$nextTick(() => { if (typeof refreshIcons === 'function') refreshIcons(); });
                this.check();
            },
            check() {
                if (typeof Notification === 'undefined') {
                    this.blocked = true;
                    this.denied = true;
                    this.$nextTick(() => { if (typeof refreshIcons === 'function') refreshIcons(); });
                    return;
                }
                const p = Notification.permission;
                if (p === 'granted') {
                    this.blocked = false;
                    this.denied = false;
                } else if (p === 'denied') {
                    this.blocked = true;
                    this.denied = true;
                } else {
                    this.blocked = true;
                    this.denied = false;
                }
                this.$nextTick(() => { if (typeof refreshIcons === 'function') refreshIcons(); });
            },
            request() {
                if (typeof Notification === 'undefined' || this.requesting) return;
                this.requesting = true;
                Notification.requestPermission().then((p) => {
                    this.requesting = false;
                    if (p === 'granted') {
                        this.blocked = false;
                        this.denied = false;
                    } else if (p === 'denied') {
                        this.blocked = true;
                        this.denied = true;
                    } else {
                        this.blocked = true;
                        this.denied = false;
                    }
                    this.$nextTick(() => { if (typeof refreshIcons === 'function') refreshIcons(); });
                }).catch(() => { this.requesting = false; });
            }
        }" x-init="init()" x-show="blocked" x-cloak
             class="fixed inset-0 z-[999999] flex items-center justify-center bg-slate-950/95 p-4">
            <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-[0_25px_60px_-15px_rgba(15,23,42,0.8)] dark:bg-slate-900">
                <div class="flex flex-col items-center px-8 py-8 text-center">
                    <div class="mb-4 flex size-12 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-500/10">
                        <i data-lucide="bell" class="size-6 text-amber-600 dark:text-amber-400"></i>
                    </div>
                    <h3 class="mb-2 text-lg font-semibold text-slate-900 dark:text-white" x-text="denied ? '{{ addslashes(__('app.notifications.block_denied_title')) }}' : '{{ addslashes(__('app.notifications.block_title')) }}'"></h3>
                    <p class="max-w-sm text-sm leading-6 text-slate-500 dark:text-slate-400" x-text="denied ? '{{ addslashes(__('app.notifications.block_denied_desc')) }}' : '{{ addslashes(__('app.notifications.block_desc')) }}'"></p>
                </div>
                <div class="px-8 pb-8" x-show="!denied">
                    <button @click="request()" :disabled="requesting" type="button" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-kanban-primary px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-kanban-primary/90 disabled:opacity-60">
                        <i data-lucide="bell-ring" class="size-4"></i>
                        <span x-text="requesting ? '{{ addslashes(__('app.board.processing')) }}' : '{{ addslashes(__('app.notifications.block_allow')) }}'"></span>
                    </button>
                </div>
            </div>
        </div>
        @endauth

        {{-- Browser notifications --}}
        <script>
            window.kanbanNotifI18n = {
                mentionTitle: {!! json_encode(__('app.notifications.browser_title_mention')) !!},
                assignmentTitle: {!! json_encode(__('app.notifications.browser_title_assignment')) !!},
                reactionTitle: {!! json_encode(__('app.notifications.browser_title_reaction')) !!},
                attachmentTitle: {!! json_encode(__('app.notifications.browser_title_attachment')) !!},
                descriptionTitle: {!! json_encode(__('app.notifications.browser_title_description')) !!},
                genericTitle: {!! json_encode(__('app.notifications.browser_title_generic')) !!},
                genericBody: {!! json_encode(__('app.notifications.browser_generic')) !!},
                mentionBody: {!! json_encode(__('app.notifications.browser_mention')) !!},
                reactionBody: {!! json_encode(__('app.notifications.browser_reaction')) !!},
                attachmentBody: {!! json_encode(__('app.notifications.browser_attachment')) !!},
                descriptionBody: {!! json_encode(__('app.notifications.browser_description')) !!},
                assignedDeveloper: {!! json_encode(__('app.notifications.browser_assigned_developer')) !!},
                unassignedDeveloper: {!! json_encode(__('app.notifications.browser_unassigned_developer')) !!},
                assignedTester: {!! json_encode(__('app.notifications.browser_assigned_tester')) !!},
                unassignedTester: {!! json_encode(__('app.notifications.browser_unassigned_tester')) !!},
                assignedResponsible: {!! json_encode(__('app.notifications.browser_assigned_responsible')) !!},
                unassignedResponsible: {!! json_encode(__('app.notifications.browser_unassigned_responsible')) !!},
                icon: '{{ asset('kartos-icon.svg') }}',
            };

            window.kanbanNotifSound = function () {
                try {
                    var Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    var ctx = new Ctx();
                    var now = ctx.currentTime;
                    [784, 1046.5, 1318.5].forEach(function (f, i) {
                        var osc = ctx.createOscillator();
                        var gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.value = f;
                        gain.gain.setValueAtTime(0.0001, now + i * 0.1);
                        gain.gain.exponentialRampToValueAtTime(0.12, now + i * 0.1 + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.0001, now + i * 0.1 + 0.3);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now + i * 0.1);
                        osc.stop(now + i * 0.1 + 0.35);
                    });
                } catch (err) {}
            };

            window.kanbanShowBrowserNotification = function (payload) {
                if (!payload || !('Notification' in window)) return;
                var i18n = window.kanbanNotifI18n || {};
                var title = i18n.assignmentTitle || 'kartos';
                var body = '';
                if (payload.category === 'mention') {
                    title = i18n.mentionTitle || title;
                    body = (i18n.mentionBody || '').replace(':actor', payload.actor_name || '').replace(':card', payload.card_title || '');
                } else if (payload.category === 'reaction' || payload.emoji) {
                    title = i18n.reactionTitle || title;
                    body = (i18n.reactionBody || '')
                        .replace(':actor', payload.actor_name || '')
                        .replace(':emoji', payload.emoji || '')
                        .replace(':card', payload.card_title || '');
                } else if (payload.category === 'assignment') {
                    var role = payload.role === 'tester' ? 'Tester' : (payload.role === 'responsible' ? 'Responsible' : 'Developer');
                    var key = (payload.assigned ? 'assigned' : 'unassigned') + role;
                    body = ((i18n[key] || '') || '').replace(':actor', payload.actor_name || '').replace(':card', payload.card_title || '');
                } else if (payload.category === 'attachment') {
                    title = i18n.attachmentTitle || title;
                    body = (i18n.attachmentBody || '')
                        .replace(':actor', payload.actor_name || '')
                        .replace(':card', payload.card_title || '');
                } else if (payload.category === 'description') {
                    title = i18n.descriptionTitle || title;
                    body = (i18n.descriptionBody || '')
                        .replace(':actor', payload.actor_name || '')
                        .replace(':card', payload.card_title || '');
                } else {
                    title = i18n.genericTitle || title;
                    body = (i18n.genericBody || '').replace(':actor', payload.actor_name || '');
                }
                if (Notification.permission !== 'granted') return;

                var options = {
                    body: body,
                    icon: i18n.icon,
                    tag: 'kanban-' + (payload.card_id || '') + '-' + Date.now(),
                    data: { url: payload.url || '' },
                };

                window.kanbanNotifSound();

                function showFallback() {
                    try {
                        var n = new Notification(title, options);
                        n.onclick = function () {
                            if (options.data && options.data.url) window.location.href = options.data.url;
                            n.close();
                        };
                    } catch (err) {}
                }

                if ('serviceWorker' in navigator) {
                    navigator.serviceWorker.getRegistration().then(function (reg) {
                        if (reg && reg.active && typeof reg.showNotification === 'function') {
                            try {
                                reg.showNotification(title, options);
                                return;
                            } catch (err) {}
                        }
                        showFallback();
                    }).catch(function () {
                        showFallback();
                    });
                } else {
                    showFallback();
                }
            };

            window.addEventListener('notifications-updated', function (e) {
                window.kanbanShowBrowserNotification(e.detail || {});
            });

            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js').catch(function () {});
                });
            }

document.addEventListener('click', function (e) {
                var bell = e.target && e.target.closest ? e.target.closest('#notifications-bell') : null;
                if (bell && 'Notification' in window && Notification.permission === 'default') {
                    Notification.requestPermission();
                }
            }, true);
        </script>

        <script>
            window.addEventListener('load', function () {
                var uid = document.body && document.body.dataset.userId;
                if (!uid || !window.Echo || !window.Livewire) return;

                window.Echo.private('notifications.' + uid).listen(
                    '.App\\Events\\NotificationReceived',
                    function () {
                        var bell = document.querySelector('#notifications-bell');
                        var root = bell ? bell.closest('[wire\\:id]') : null;
                        var comp = root && window.Livewire ? window.Livewire.first('notifications.bell') : null;
                        if (comp && typeof comp.call === 'function') comp.call('refresh');
                    }
                );
            });
        </script>

        @livewireScripts
    </body>
</html>