<div class="sm:relative" x-data="{ open: false, allOpen: false }" @click.outside="open = false" wire:poll.keep-alive.5s="refresh">
    <button type="button"
            id="notifications-bell"
            @click="open = !open; if (open) $wire.markAllRead()"
            class="relative flex items-center rounded-xl px-2 py-1 text-white transition hover:bg-white/10"
            :style="open ? 'background: rgba(255,255,255,.16)' : ''"
            aria-label="{{ __('app.notifications.label') }}"
            :aria-label="open ? '{{ __('app.notifications.close') }}' : '{{ __('app.notifications.label') }}'">
        <i data-lucide="bell" class="size-4 text-white"></i>
        @if ($unread > 0)
            <span wire:key="notif-badge"
                  class="absolute -right-0.5 -top-0.5 z-10 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[0.6rem] font-bold text-white">
                {{ $unread > 99 ? '99+' : $unread }}
            </span>
        @endif
    </button>

    {{-- dropdown --}}
    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click="open = false"
         class="absolute right-3 top-full z-40 mt-1 w-80 max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-kanban-float sm:right-0 sm:top-auto sm:mt-3"
         aria-label="{{ __('app.notifications.title') }}">
        <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-4 py-3">
            <span class="text-sm font-semibold text-slate-900">{{ __('app.notifications.title') }}</span>
        </div>
        <div class="max-h-96 overflow-y-auto divide-y divide-slate-100 px-2 py-2" role="list">
            @php $lastGroup = null; @endphp
            @forelse (array_slice($latest, 0, \App\Livewire\Notifications\Bell::DROPDOWN_LIMIT) as $notification)
                @php
                    $notificationGroup = $notification['created_group'] ?? '';
                    $showGroup = $notificationGroup !== '' && $lastGroup !== $notificationGroup;
                    if ($showGroup) {
                        $lastGroup = $notificationGroup;
                    }
                @endphp
                @if ($showGroup)
                    <div class="flex items-center px-2 py-2">
                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $notificationGroup }}</span>
                    </div>
                @endif
                @include('livewire.notifications._item', ['notification' => $notification])
            @empty
                <div class="flex flex-col items-center justify-center gap-2 px-4 py-10 text-center">
                    <span class="flex size-10 items-center justify-center rounded-full bg-slate-100">
                        <i data-lucide="bell-off" class="size-5 text-slate-400"></i>
                    </span>
                    <p class="text-sm text-slate-400">{{ __('app.notifications.empty') }}</p>
                </div>
            @endforelse
        </div>
        @if ($total > \App\Livewire\Notifications\Bell::DROPDOWN_LIMIT)
            <div class="border-t border-slate-100 bg-slate-50 px-2 py-2">
                <button type="button"
                        @click="open = false; allOpen = true; $wire.openAll()"
                        class="flex w-full items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold text-kanban-primary transition hover:opacity-80">
                    <i data-lucide="external-link" class="size-4"></i>
                    {{ __('app.notifications.see_all') }}
                </button>
            </div>
        @endif
    </div>

    {{-- modal: todas as notificações --}}
    <div x-show="allOpen" x-cloak
         @keydown.escape.window="allOpen = false; $wire.closeAll()"
         x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ __('app.notifications.all_title') }}">
        <div class="modal-backdrop" @click="allOpen = false; $wire.closeAll()"></div>

        <div class="relative flex w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             style="max-height: 80vh"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-4 py-4">
                <h5 class="flex items-center gap-2 text-lg font-bold text-slate-900">
                    <i data-lucide="bell" class="size-5 text-kanban-primary"></i>
                    {{ __('app.notifications.all_title') }}
                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $total }}</span>
                </h5>
                <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.notifications.close') }}"
                        @click="allOpen = false; $wire.closeAll()">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto divide-y divide-slate-100 px-2 py-2" id="notif-all-scroll" role="list">
                @if ($allOpen)
                    @php $lastGroup = null; @endphp
                    @forelse ($allItems as $notification)
                        @php
                            $notificationGroup = $notification['created_group'] ?? '';
                            $showGroup = $notificationGroup !== '' && $lastGroup !== $notificationGroup;
                            if ($showGroup) {
                                $lastGroup = $notificationGroup;
                            }
                        @endphp
                        @if ($showGroup)
                            <div class="flex items-center px-2 py-2">
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $notificationGroup }}</span>
                            </div>
                        @endif
                        @include('livewire.notifications._item', ['notification' => $notification])
                    @empty
                        <div class="flex flex-col items-center justify-center gap-2 px-4 py-10 text-center">
                            <span class="flex size-10 items-center justify-center rounded-full bg-slate-100">
                                <i data-lucide="bell-off" class="size-5 text-slate-400"></i>
                            </span>
                            <p class="text-sm text-slate-400">{{ __('app.notifications.empty') }}</p>
                        </div>
                    @endforelse

                    @if ($total > $allPage * $allPerPage)
                        <div wire:key="all-sentinel-{{ $allPage }}"
                             x-data
                             x-init="
                                const el = $el;
                                let busy = false;
                                const io = new IntersectionObserver((entries) => {
                                    if (busy) return;
                                    if (entries.some((e) => e.isIntersecting)) {
                                        busy = true;
                                        $wire.loadMore().finally(() => { busy = false; });
                                    }
                                }, { root: el.parentElement || document, rootMargin: '40px' });
                                io.observe(el);
                             "
                             class="flex items-center justify-center gap-2 py-3 text-xs text-slate-400">
                            <i data-lucide="loader-circle" class="size-4 animate-spin"></i>
                            {{ __('app.notifications.loading') }}
                        </div>
                    @elseif ($total > 0)
                        <div class="flex items-center justify-center gap-2 px-2 py-4 text-xs text-slate-400">
                            <i data-lucide="check" class="size-3"></i>
                            {{ __('app.notifications.up_to_date') }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>