<div class="mx-auto w-full max-w-4xl">
    <div class="mb-6 flex w-screen flex-wrap items-start justify-between gap-3 px-4 sm:px-6 ml-[calc(50%-50vw)]">
        <div class="min-w-0">
            <div class="mb-1 flex items-center gap-2">
                <a href="{{ route('boards.show', $board) }}" class="back-link" aria-label="{{ __('app.board.back_to_boards') }}">
                    <i data-lucide="arrow-left" class="size-4"></i>
                </a>
                <div class="min-w-0">
                    <h4 class="text-2xl font-bold text-slate-900">{{ __('app.permissions.title') }}</h4>
                    <p class="mt-1 text-sm text-slate-500">{{ __('app.permissions.subtitle', ['name' => $board->name]) }}</p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <x-board-settings-menu :board="$board" />
        </div>
    </div>

    <div class="mb-4 flex items-start gap-3 rounded-xl border border-kanban-primary/15 bg-kanban-primary-light/50 px-4 py-3 text-sm text-[#1f6f80]">
        <i data-lucide="shield" class="mt-0.5 size-4 shrink-0"></i>
        <p class="mb-0">{{ __('app.permissions.info_note') }}</p>
    </div>

    @php
        $groups = \App\Enums\BoardPermission::configurableGroups();
        $groupLabels = [
            'tasks' => __('app.permissions.group_tasks'),
            'collaboration' => __('app.permissions.group_collaboration'),
            'columns' => __('app.permissions.group_columns'),
            'board' => __('app.permissions.group_board'),
        ];
        $groupIcons = [
            'tasks' => 'list-checks',
            'collaboration' => 'message-square',
            'columns' => 'columns-3',
            'board' => 'settings',
        ];
    @endphp

    @if ($this->members->isEmpty())
        <div class="card px-4 py-12 text-center text-sm text-slate-500">
            <div class="empty-icon mb-3">
                <i data-lucide="users" class="size-5"></i>
            </div>
            <p class="mb-1">{{ __('app.permissions.no_members') }}</p>
            <p class="mb-0">{{ __('app.permissions.add_members_first') }}
                <a href="{{ route('boards.members', $board) }}" class="font-semibold text-kanban-primary no-underline hover:underline">{{ __('app.permissions.members_page') }}</a>.
            </p>
        </div>
    @else
        <div class="card divide-y divide-slate-100">
            @foreach ($this->members as $member)
                <div wire:key="perm-member-{{ $member->id }}" x-data="{ permOpen: false }" @keydown.escape.window="if (permOpen) permOpen = false">
                    <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-avatar :user="$member" size="h-9 w-9" text-size="text-[0.72rem]" />
                            <div class="min-w-0">
                                <div class="truncate text-sm font-semibold text-slate-900">{{ $member->name }}</div>
                                <div class="truncate text-xs text-slate-500">{{ $member->email }}</div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline shrink-0" @click="permOpen = true">
                            <i data-lucide="shield" class="size-4"></i>
                            <span class="hidden sm:inline">{{ __('app.permissions.title') }}</span>
                        </button>
                    </div>

                    <div x-cloak
                         x-show="permOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="fixed inset-0 z-50 flex items-center justify-center p-4"
                         role="dialog" aria-modal="true"
                         aria-label="{{ __('app.permissions.title') }} — {{ $member->name }}">
                        <div class="modal-backdrop" @click="permOpen = false"></div>

                        <div class="relative flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-kanban-float"
                             x-show="permOpen"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-6"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-6"
                             @click.stop>
                            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/80 px-5 py-4 sm:px-6">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-avatar :user="$member" size="h-10 w-10" text-size="text-sm" />
                                    <div class="min-w-0">
                                        <h5 class="truncate text-lg font-bold text-slate-900">{{ $member->name }}</h5>
                                        <p class="mb-0 truncate text-sm text-slate-500">{{ __('app.permissions.title') }}</p>
                                    </div>
                                </div>
                                <button type="button" class="btn-close shrink-0" aria-label="{{ __('app.board.close') }}" @click="permOpen = false">
                                    <i data-lucide="x" class="size-4"></i>
                                </button>
                            </div>

                            <div class="overflow-y-auto p-4 sm:p-6">
                                <div class="grid gap-0 divide-y divide-slate-100 rounded-xl border border-slate-200 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                                    @foreach ($groups as $groupKey => $permissions)
                                        <div class="p-4 sm:p-5 {{ $loop->index >= 2 ? 'lg:border-t lg:border-slate-100' : '' }}">
                                            <div class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                                                <i data-lucide="{{ $groupIcons[$groupKey] ?? 'shield' }}" class="size-3.5"></i>
                                                {{ $groupLabels[$groupKey] ?? $groupKey }}
                                            </div>
                                            <div class="space-y-2">
                                                @foreach ($permissions as $perm)
                                                    @php $enabled = $this->hasPermission($member->id, $perm->value); @endphp
                                                    <label class="flex cursor-pointer items-start justify-between gap-3 rounded-lg px-2 py-1.5 transition hover:bg-slate-50">
                                                        <span class="min-w-0 text-sm leading-5 text-slate-700">{{ $perm->label() }}</span>
                                                        <span class="kanban-switch mt-0.5 shrink-0">
                                                            <input type="checkbox"
                                                                   role="switch"
                                                                   {{ $enabled ? 'checked' : '' }}
                                                                   wire:click="togglePermission({{ $member->id }}, '{{ $perm->value }}')"
                                                                   aria-label="{{ $perm->label() }} — {{ $member->name }}">
                                                            <span class="slider"></span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
