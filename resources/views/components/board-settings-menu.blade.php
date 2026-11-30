@php($u = auth()->user())
@if ($board->userCan($u, \App\Enums\BoardPermission::MANAGE_TAGS)
    || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_SYSTEMS)
    || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_PRIORITIES)
    || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_TYPES)
    || $board->userCan($u, \App\Enums\BoardPermission::VIEW_REPORTS)
    || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_MEMBERS)
    || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_PERMISSIONS))
    <div class="relative max-sm:static" x-data="{ open: false }" @click.outside="open = false">
        <button type="button" @click="open = !open"
                class="btn btn-outline btn-sm"
                :class="{ 'border-slate-300 bg-slate-100': open }"
                aria-label="{{ __('app.board.settings_btn') }}"
                aria-haspopup="menu"
                :aria-expanded="open.toString()">
            <i data-lucide="settings" class="size-4"></i>
            <span class="hidden sm:inline">{{ __('app.board.settings_btn') }}</span>
            <i data-lucide="chevron-down" class="size-3.5"></i>
        </button>
        <div x-show="open" x-cloak
             x-transition:enter="transition ease-out duration-100"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-75"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="absolute right-0 z-30 mt-2 w-60 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-kanban-float max-sm:right-3"
             role="menu">
            @if ($board->userCan($u, \App\Enums\BoardPermission::MANAGE_TAGS))
                <a href="{{ route('boards.tags', $board) }}" role="menuitem" @click="open = false"
                   class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-[var(--kanban-ink)] transition hover:bg-slate-100">
                    <i data-lucide="tags" class="size-4 text-slate-500"></i> {{ __('app.board.tags_btn') }}
                </a>
            @endif
            @if ($board->userCan($u, \App\Enums\BoardPermission::MANAGE_SYSTEMS))
                <a href="{{ route('boards.systems', $board) }}" role="menuitem" @click="open = false"
                   class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-[var(--kanban-ink)] transition hover:bg-slate-100">
                    <i data-lucide="server" class="size-4 text-slate-500"></i> {{ __('app.board.systems_btn') }}
                </a>
            @endif
            @if ($board->userCan($u, \App\Enums\BoardPermission::MANAGE_PRIORITIES))
                <a href="{{ route('boards.priorities', $board) }}" role="menuitem" @click="open = false"
                   class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-[var(--kanban-ink)] transition hover:bg-slate-100">
                    <i data-lucide="gauge" class="size-4 text-slate-500"></i> {{ __('app.board.priorities_btn') }}
                </a>
            @endif
            @if ($board->userCan($u, \App\Enums\BoardPermission::MANAGE_TYPES))
                <a href="{{ route('boards.types', $board) }}" role="menuitem" @click="open = false"
                   class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-[var(--kanban-ink)] transition hover:bg-slate-100">
                    <i data-lucide="layers" class="size-4 text-slate-500"></i> {{ __('app.board.types_btn') }}
                </a>
            @endif
            @if ($board->userCan($u, \App\Enums\BoardPermission::VIEW_REPORTS))
                <a href="{{ route('boards.reports', $board) }}" role="menuitem" @click="open = false"
                   class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-[var(--kanban-ink)] transition hover:bg-slate-100">
                    <i data-lucide="bar-chart-3" class="size-4 text-slate-500"></i> {{ __('app.board.reports_btn') }}
                </a>
            @endif
            @if (($board->userCan($u, \App\Enums\BoardPermission::MANAGE_TAGS) || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_SYSTEMS) || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_PRIORITIES) || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_TYPES) || $board->userCan($u, \App\Enums\BoardPermission::VIEW_REPORTS))
                && ($board->userCan($u, \App\Enums\BoardPermission::MANAGE_MEMBERS) || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_PERMISSIONS)))
                <div class="my-1 h-px bg-slate-200" role="separator"></div>
            @endif
            @if ($board->userCan($u, \App\Enums\BoardPermission::MANAGE_MEMBERS) || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_PERMISSIONS))
                <a href="{{ route('boards.members', $board) }}" role="menuitem" @click="open = false"
                   class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-[var(--kanban-ink)] transition hover:bg-slate-100">
                    <i data-lucide="users" class="size-4 text-slate-500"></i> {{ __('app.members.title') }}
                </a>
            @endif
        </div>
    </div>
@endif