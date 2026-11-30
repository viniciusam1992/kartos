<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-3">
                <div class="icon-chip">
                    <i data-lucide="layout-grid" class="size-5"></i>
                </div>
                <div>
                    <h4 class="text-xl font-bold text-slate-900">{{ __('app.dashboard.my_boards') }}</h4>
                </div>
            </div>
        </div>
    </div>

    @if ($this->boards->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">
                <i data-lucide="clipboard-list" class="size-7"></i>
            </div>
            <h5 class="mb-1.5 text-lg font-bold text-slate-900">{{ __('app.dashboard.no_boards') }}</h5>
            <p class="mb-0 text-sm text-slate-500">{{ __('app.dashboard.no_boards_hint') }}</p>
            @if ($this->canCreateBoards())
                <button type="button" wire:click="openCreateModal" class="btn btn-primary btn-sm mt-5">
                    <i data-lucide="plus" class="size-4"></i> {{ __('app.dashboard.create_first_board') }}
                </button>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($this->boards as $board)
                <div class="card board-tile">
                    <div class="flex items-start justify-between gap-3 p-4 pb-3">
                        <h6 class="min-w-0 truncate pr-2 text-base font-bold text-slate-900">{{ $board->name }}</h6>
                        <a href="{{ route('boards.show', $board) }}" class="stretched-link" aria-label="{{ $board->name }}"></a>
                    </div>

                    <div class="px-4 pb-3">
                        @if ($board->description)
                            <p class="text-sm leading-relaxed text-slate-500">{{ Str::limit($board->description, 90) }}</p>
                        @else
                            <p class="text-sm italic text-slate-400">{{ __('app.dashboard.no_description') }}</p>
                        @endif
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-100 px-4 py-3">
                        <small class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                            <i data-lucide="columns-3" class="size-3.5"></i>
                            {{ trans_choice('app.dashboard.columns', $board->columns_count, ['count' => $board->columns_count]) }}
                        </small>

                        @if ($board->userCan(auth()->user(), \App\Enums\BoardPermission::DELETE_BOARD))
                            <button type="button" class="btn btn-sm btn-danger-ghost relative z-10 px-1.5"
                                    x-data
                                    @click="$confirm('{{ js_quote(__('app.dashboard.confirm_delete_board', ['name' => $board->name])) }}').then(ok => ok && $wire.deleteBoard({{ $board->id }}))">
                                <i data-lucide="trash-2" class="size-4"></i>
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach

            @if ($this->canCreateBoards())
                <button type="button" wire:click="openCreateModal"
                        class="board-tile-ghost flex min-h-[148px] flex-col items-center justify-center gap-2 p-4 text-center">
                    <div class="icon-chip h-11 w-11 border border-kanban-primary/20">
                        <i data-lucide="plus" class="size-5"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-600">{{ __('app.dashboard.new_board') }}</span>
                </button>
            @endif
        </div>
    @endif

    {{-- Create Board Modal --}}
    <div x-data="modalScroll(['$wire.showCreateBoardModal'])"
         x-show="$wire.showCreateBoardModal"
         @keydown.escape.window="closeOnEscape('closeCreateModal')"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ __('app.dashboard.create_new_board') }}">
        <div class="modal-backdrop"></div>

        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <form wire:submit="createBoard">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                    <h5 class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                        <div class="icon-chip h-9 w-9">
                            <i data-lucide="circle-plus" class="size-4.5"></i>
                        </div>
                        {{ __('app.dashboard.create_new_board') }}
                    </h5>
                    <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.dashboard.close') }}"
                            wire:click="closeCreateModal">
                        <i data-lucide="x" class="size-5"></i>
                    </button>
                </div>

                <div class="px-6 py-5">
                    <label for="name" class="label">{{ __('app.dashboard.name') }} <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="name" id="name"
                           class="input @error('name') input-error @enderror"
                           placeholder="{{ __('app.dashboard.name_placeholder') }}" required>
                    @error('name') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror

                    <label for="description" class="label mt-4">{{ __('app.dashboard.description') }}</label>
                    <input type="text" wire:model="description" id="description"
                           class="input"
                           placeholder="{{ __('app.dashboard.description_placeholder') }}" maxlength="1000">
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                    <button type="button" class="btn btn-outline btn-sm" wire:click="closeCreateModal">
                        {{ __('app.dashboard.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled">
                        <i data-lucide="plus" class="size-4"></i> {{ __('app.dashboard.create') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>