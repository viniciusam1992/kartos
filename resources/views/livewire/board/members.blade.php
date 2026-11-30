<div class="mx-auto w-full max-w-4xl">
    <div class="mb-6 flex w-screen flex-wrap items-start justify-between gap-3 px-4 sm:px-6 ml-[calc(50%-50vw)]">
        <div class="min-w-0">
            <div class="mb-1 flex items-center gap-2">
                <a href="{{ route('boards.show', $board) }}" class="back-link" aria-label="{{ __('app.board.back_to_boards') }}">
                    <i data-lucide="arrow-left" class="size-4"></i>
                </a>
                <div class="min-w-0">
                    <h4 class="text-2xl font-bold text-slate-900">{{ __('app.members.title') }}</h4>
                    <p class="mt-1 text-sm text-slate-500">{{ __('app.members.subtitle', ['name' => $board->name]) }}</p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <x-board-settings-menu :board="$board" />
        </div>
    </div>

    @if ($canManageMembers)
        <div class="card mb-4 p-5">
            <div class="mb-4 flex items-center gap-2">
                <div class="icon-chip h-8 w-8">
                    <i data-lucide="user-plus" class="size-4"></i>
                </div>
                <h6 class="font-bold text-slate-900">{{ __('app.members.add_member') }}</h6>
            </div>

            <form wire:submit="addMember" class="grid grid-cols-1 items-start gap-4 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <label for="newMemberEmail" class="label">{{ __('app.members.email') }}</label>
                    <input type="email" wire:model="newMemberEmail" id="newMemberEmail"
                           class="input @error('newMemberEmail') input-error @enderror"
                           placeholder="{{ __('app.members.email_placeholder') }}" required>
                    @error('newMemberEmail') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-4">
                    <label for="newMemberRole" class="label">{{ __('app.members.role') }}</label>
                    <x-select wire:model="newMemberRole"
                              :placeholder="__('app.members.member')"
                              :options="[
                                  ['value' => 'member', 'label' => __('app.members.member'), 'icon' => 'user', 'iconColor' => 'text-slate-500'],
                                  ['value' => 'admin', 'label' => __('app.members.admin'), 'icon' => 'crown', 'iconColor' => 'text-kanban-primary'],
                              ]" />
                </div>
                <div class="sm:col-span-3">
                    <span class="label invisible" aria-hidden="true">&nbsp;</span>
                    <button type="submit" class="btn btn-primary btn-lg w-full">
                        <i data-lucide="plus" class="size-4"></i> {{ __('app.members.add') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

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

    <div class="card">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
            <div class="icon-chip h-7 w-7">
                <i data-lucide="users" class="size-3.5"></i>
            </div>
            <h6 class="font-bold text-slate-900">{{ __('app.members.heading') }}
                <span class="font-normal text-slate-400">({{ $this->members->count() }})</span>
            </h6>
        </div>

        @if ($this->members->isEmpty())
            <div class="py-12 text-center">
                <div class="empty-icon mb-3">
                    <i data-lucide="users" class="size-5"></i>
                </div>
                <p class="text-sm text-slate-500">{{ __('app.members.no_members') }}</p>
            </div>
        @else
            @php $adminCount = $this->members->filter(fn ($m) => ($m->pivot->role ?? 'member') === 'admin')->count(); @endphp
            <div class="divide-y divide-slate-100">
                @foreach ($this->members as $member)
                    @php
                        $isAdmin = ($member->pivot->role ?? 'member') === 'admin';
                        $isLastAdmin = $isAdmin && $adminCount === 1;
                    @endphp
                    <div wire:key="member-{{ $member->id }}" x-data="{ permOpen: false }" @keydown.escape.window="if (permOpen) permOpen = false">
                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-avatar :user="$member" size="h-9 w-9" :variant="$isAdmin ? 'dark' : 'gray'" />
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-slate-900">
                                        {{ $member->name }}
                                        @if ($isAdmin)
                                            <i data-lucide="crown" class="ml-0.5 inline size-3.5 text-kanban-primary" title="{{ __('app.members.admin') }}"></i>
                                        @endif
                                    </div>
                                    <small class="truncate text-slate-500">{{ $member->email }}</small>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                @if ($canManagePermissions && ! $isAdmin)
                                    <button type="button" class="btn btn-sm btn-ghost shrink-0 px-2 text-slate-500 hover:text-slate-700" @click="permOpen = true" title="{{ __('app.permissions.title') }}" aria-label="{{ __('app.permissions.title') }}">
                                        <i data-lucide="shield" class="size-4"></i>
                                        <span class="hidden sm:inline">{{ __('app.board.permissions_btn') }}</span>
                                    </button>
                                @endif

                                @if ($canManageMembers && $isLastAdmin)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-sm font-medium text-slate-500"
                                          title="{{ __('app.members.last_admin_locked') }}">
                                        <i data-lucide="crown" class="size-3.5 text-kanban-primary"></i>
                                        {{ __('app.members.admin') }}
                                    </span>
                                @elseif ($canManageMembers)
                                    <div class="relative"
                                         x-data="floatMenu({ role: '{{ $member->pivot->role }}' })"
                                         @click.outside="close(false)"
                                         @keydown.escape.window="close()">
                                        <button type="button"
                                                x-ref="anchor"
                                                @click="toggle()"
                                                :aria-expanded="open.toString()"
                                                aria-haspopup="listbox"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm font-medium text-slate-700 shadow-sm transition hover:border-slate-400 hover:bg-slate-100">
                                            <span class="flex items-center gap-1.5">
                                                <span x-show="role === 'admin'" x-cloak><i data-lucide="crown" class="size-3.5 text-kanban-primary"></i></span>
                                                <span x-show="role !== 'admin'" x-cloak><i data-lucide="user" class="size-3.5 text-slate-500"></i></span>
                                                <span x-text="role === 'admin' ? @js(__('app.members.admin')) : @js(__('app.members.member'))"></span>
                                            </span>
                                            <i data-lucide="chevron-down" class="size-3.5 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
                                        </button>

                                        <div x-show="open" x-cloak
                                             x-ref="panel"
                                             wire:ignore.self
                                             x-transition:enter="transition ease-out duration-100"
                                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                             x-transition:leave="transition ease-in duration-75"
                                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                             class="select-menu" style="max-width: 10rem;"
                                             role="listbox">
                                            <button type="button" role="option"
                                                    class="select-option"
                                                    :data-selected="role === 'admin'"
                                                    @click="role = 'admin'; close(); $wire.changeRole({{ $member->id }}, 'admin')">
                                                <i data-lucide="crown" class="size-3.5 text-kanban-primary"></i>
                                                {{ __('app.members.admin') }}
                                            </button>
                                            <button type="button" role="option"
                                                    class="select-option"
                                                    :data-selected="role === 'member'"
                                                    @click="role = 'member'; close(); $wire.changeRole({{ $member->id }}, 'member')">
                                                <i data-lucide="user" class="size-3.5 text-slate-500"></i>
                                                {{ __('app.members.member') }}
                                            </button>
                                        </div>
                                    </div>

                                    <button type="button" class="btn btn-sm btn-danger-ghost px-1.5 opacity-50 transition hover:opacity-100"
                                            x-data
                                            @click="$confirm('{{ js_quote(__('app.members.confirm_remove_member', ['name' => $member->name])) }}').then(ok => ok && $wire.removeMember({{ $member->id }}))">
                                        <i data-lucide="user-minus" class="size-4"></i>
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if ($canManagePermissions && ! $isAdmin)
                            <div x-cloak
                                 x-show="permOpen"
                                 x-transition.opacity.duration.150ms
                                 class="fixed inset-0 z-50 flex items-center justify-center p-4"
                                 role="dialog" aria-modal="true"
                                 aria-label="{{ __('app.permissions.title') }} — {{ $member->name }}">
                                <div class="modal-backdrop" @click="permOpen = false"></div>

                                <div class="relative flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-kanban-float"
                                     @click.stop>
                                    <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-4 sm:px-6">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <x-avatar :user="$member" size="h-10 w-10" text-size="text-sm" />
                                            <div class="min-w-0">
                                                <h5 class="truncate text-lg font-bold text-slate-900">{{ $member->name }}</h5>
                                                <p class="mb-0 truncate text-sm text-slate-500">{{ __('app.permissions.title') }}</p>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-ghost btn-sm shrink-0 px-2" aria-label="{{ __('app.board.close') }}" @click="permOpen = false">
                                            <i data-lucide="x" class="size-5"></i>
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
                                                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-lg px-2 py-1.5 transition hover:bg-slate-50 dark:hover:bg-white/5">
                                                                <span class="min-w-0 text-sm leading-5 text-slate-700">{{ $perm->label() }}</span>
                                                                <span class="kanban-switch shrink-0">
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
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
