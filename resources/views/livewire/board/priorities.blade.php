<div class="mx-auto w-full max-w-3xl">
    <div class="mb-6 flex w-screen flex-wrap items-start justify-between gap-3 px-4 sm:px-6 ml-[calc(50%-50vw)]">
        <div class="min-w-0">
        <div class="mb-1 flex items-center gap-2">
            <a href="{{ route('boards.show', $board) }}" class="back-link" aria-label="{{ __('app.board.back_to_boards') }}">
                <i data-lucide="arrow-left" class="size-4"></i>
            </a>
            <div class="min-w-0">
            <h4 class="text-2xl font-bold text-slate-900">{{ __('app.priorities.title') }}</h4>
                <p class="mt-1 text-sm text-slate-500">{{ __('app.priorities.subtitle', ['name' => $board->name]) }}</p>
            </div>
        </div>
    </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <button type="button" class="btn btn-primary btn-sm" wire:click="openCreateModal">
                <i data-lucide="plus" class="size-4"></i>
                {{ __('app.priorities.new_priority') }}
            </button>
            <x-board-settings-menu :board="$board" />
        </div>
    </div>

    {{-- Priorities list --}}
    <div class="card overflow-hidden">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
            <div class="icon-chip h-7 w-7">
                <i data-lucide="gauge" class="size-3.5"></i>
            </div>
            <h6 class="font-bold text-slate-900">{{ __('app.priorities.heading') }}
                <span class="font-normal text-slate-400">({{ $this->priorities->count() }})</span>
            </h6>
        </div>

        @if ($this->priorities->isEmpty())
            <div class="py-12 text-center">
                <div class="empty-icon mb-3">
                    <i data-lucide="gauge" class="size-5"></i>
                </div>
                <p class="text-sm text-slate-500">{{ __('app.priorities.no_priorities') }}</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($this->priorities as $priority)
                    <div class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="flex items-center gap-2">
                            <span class="priority-chip" style="--priority-color: {{ $priority->color }};">
                                {{ $priority->name }}
                            </span>
                            <span class="text-xs text-slate-400">#{{ $priority->sort }}</span>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            <button type="button" class="btn btn-sm btn-ghost px-1.5" aria-label="{{ __('app.priorities.edit') }}"
                                    wire:click="openEditModal({{ $priority->id }})">
                                <i data-lucide="pencil" class="size-4"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-danger-ghost px-1.5" aria-label="{{ __('app.priorities.delete') }}"
                                    x-data
                                    @click="$confirm('{{ js_quote(__('app.priorities.confirm_delete', ['name' => $priority->name])) }}').then(ok => ok && $wire.deletePriority({{ $priority->id }}))">
                                <i data-lucide="trash-2" class="size-4"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Priority Modal --}}
    <div x-data="modalScroll(['$wire.showPriorityModal'])"
         x-show="$wire.showPriorityModal"
         @keydown.escape.window="closeOnEscape('closeModal')"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         role="dialog" aria-modal="true"
         aria-label="{{ $editingPriorityId ? __('app.priorities.edit_priority') : __('app.priorities.new_priority') }}">
        <div class="modal-backdrop"></div>

        <div class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <div class="flex items-center justify-between border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                <h5 class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                    <div class="icon-chip h-9 w-9">
                        <i data-lucide="{{ $editingPriorityId ? 'pencil' : 'gauge' }}" class="size-4.5"></i>
                    </div>
                    {{ $editingPriorityId ? __('app.priorities.edit_priority') : __('app.priorities.new_priority') }}
                </h5>
                <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}"
                        wire:click="closeModal">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>

            <div class="px-6 py-5">
                <div class="mb-4">
                    <label for="priorityName" class="label">{{ __('app.priorities.name') }} <span class="text-red-500">*</span></label>
                    <input type="text" wire:model.live="name" id="priorityName"
                           class="input @error('name') input-error @enderror"
                           placeholder="{{ __('app.priorities.name_placeholder') }}" required autofocus>
                    @error('name') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="priorityColor" class="label">{{ __('app.priorities.color') }}</label>
                        @php
                            $presetColors = $this->colorOptions;
                        @endphp
                        <x-select
                                  iconOnly
                                  wire:model="color"
                                  :placeholder="__('app.common.select')"
                                  :options="$presetColors" />
                    </div>

                    <div>
                        <label for="prioritySort" class="label">{{ __('app.priorities.sort') }}</label>
                        <div class="flex items-stretch overflow-hidden rounded-xl border border-slate-300 bg-kanban-surface shadow-sm transition focus-within:border-kanban-primary focus-within:ring-4 focus-within:ring-kanban-primary/15 @error('sort') border-red-400 focus-within:border-red-400 focus-within:ring-red-200/60 @enderror">
                            <button type="button" @click="$wire.sort = Math.max(1, Number($refs.sortInput.value || 1) - 1)"
                                    class="flex w-10 shrink-0 items-center justify-center text-slate-500 transition hover:bg-kanban-primary-light hover:text-kanban-primary"
                                    aria-label="{{ __('app.priorities.decrease') }}">
                                <i data-lucide="minus" class="size-4"></i>
                            </button>
                            <input type="number" wire:model="sort" id="prioritySort" min="1" x-ref="sortInput"
                                   class="w-full min-w-0 border-0 bg-transparent px-1 py-2 text-center text-sm font-semibold text-slate-900 outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                            <button type="button" @click="$wire.sort = Number($refs.sortInput.value || 0) + 1"
                                    class="flex w-10 shrink-0 items-center justify-center text-slate-500 transition hover:bg-kanban-primary-light hover:text-kanban-primary"
                                    aria-label="{{ __('app.priorities.increase') }}">
                                <i data-lucide="plus" class="size-4"></i>
                            </button>
                        </div>
                        @error('sort') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <p class="mt-3 text-xs text-slate-400">{{ __('app.priorities.sort_hint') }}</p>

                <div class="mt-4">
                    <label class="label">{{ __('app.priorities.preview') }}</label>
                    <span class="priority-chip" style="--priority-color: {{ $this->color ?: '#ef4444' }};">
                        {{ $this->name ?: __('app.priorities.name_placeholder') }}
                    </span>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-6 py-4">
                <button type="button" class="btn btn-ghost btn-sm" wire:click="closeModal">
                    {{ __('app.board.cancel') }}
                </button>
                <button type="button" class="btn btn-primary btn-sm" wire:click="savePriority">
                    <i data-lucide="{{ $editingPriorityId ? 'check' : 'plus' }}" class="size-4"></i>
                    {{ $editingPriorityId ? __('app.priorities.save') : __('app.priorities.create') }}
                </button>
            </div>
        </div>
    </div>
</div>