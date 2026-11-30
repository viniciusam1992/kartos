<div class="mx-auto w-full max-w-3xl">
    <div class="mb-6 flex w-screen flex-wrap items-start justify-between gap-3 px-4 sm:px-6 ml-[calc(50%-50vw)]">
        <div class="min-w-0">
        <div class="mb-1 flex items-center gap-2">
            <a href="{{ route('boards.show', $board) }}" class="back-link" aria-label="{{ __('app.board.back_to_boards') }}">
                <i data-lucide="arrow-left" class="size-4"></i>
            </a>
            <div class="min-w-0">
            <h4 class="text-2xl font-bold text-slate-900">{{ __('app.types.title') }}</h4>
                <p class="mt-1 text-sm text-slate-500">{{ __('app.types.subtitle', ['name' => $board->name]) }}</p>
            </div>
        </div>
    </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <button type="button" class="btn btn-primary btn-sm" wire:click="openCreateModal">
                <i data-lucide="plus" class="size-4"></i>
                {{ __('app.types.new_type') }}
            </button>
            <x-board-settings-menu :board="$board" />
        </div>
    </div>

    {{-- Types list --}}
    <div class="card overflow-hidden">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
            <div class="icon-chip h-7 w-7">
                <i data-lucide="layers" class="size-3.5"></i>
            </div>
            <h6 class="font-bold text-slate-900">{{ __('app.types.heading') }}
                <span class="font-normal text-slate-400">({{ $this->types->count() }})</span>
            </h6>
        </div>

        @if ($this->types->isEmpty())
            <div class="py-12 text-center">
                <div class="empty-icon mb-3">
                    <i data-lucide="layers" class="size-5"></i>
                </div>
                <p class="text-sm text-slate-500">{{ __('app.types.no_types') }}</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($this->types as $type)
                    <div class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="tag-chip inline-flex" style="--tag-color: {{ $type->color }};">
                            @if ($type->emoji) <span class="mr-1">{{ $type->emoji }}</span> @endif
                            <span>{{ $type->name }}</span>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            <button type="button" class="btn btn-sm btn-ghost px-1.5" aria-label="{{ __('app.types.edit') }}"
                                    wire:click="openEditModal({{ $type->id }})">
                                <i data-lucide="pencil" class="size-4"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-danger-ghost px-1.5" aria-label="{{ __('app.types.delete') }}"
                                    x-data
                                    @click="$confirm('{{ js_quote(__('app.types.confirm_delete', ['name' => $type->name])) }}').then(ok => ok && $wire.deleteType({{ $type->id }}))">
                                <i data-lucide="trash-2" class="size-4"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Type Modal --}}
    <div x-data="modalScroll(['$wire.showTypeModal'])"
         x-show="$wire.showTypeModal"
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
         aria-label="{{ $editingTypeId ? __('app.types.edit_type') : __('app.types.new_type') }}">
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
                        <i data-lucide="{{ $editingTypeId ? 'pencil' : 'layers' }}" class="size-4.5"></i>
                    </div>
                    {{ $editingTypeId ? __('app.types.edit_type') : __('app.types.new_type') }}
                </h5>
                <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}"
                        wire:click="closeModal">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>

            <div class="px-6 py-5">
                <div class="mb-4">
                    <label for="typeName" class="label">{{ __('app.types.name') }} <span class="text-red-500">*</span></label>
                    <input type="text" wire:model.live="name" id="typeName"
                           class="input @error('name') input-error @enderror"
                           placeholder="{{ __('app.types.name_placeholder') }}" required autofocus>
                    @error('name') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="typeEmoji" class="label">{{ __('app.types.emoji') }}</label>
                        @php
                            $presetEmojis = $this->emojiOptions;
                        @endphp
                        <x-select
                                  iconOnly
                                  wire:model="emoji"
                                  :placeholder="__('app.types.no_emoji')"
                                  none
                                  :none-label="__('app.types.no_emoji')"
                                  :options="$presetEmojis" />
                    </div>

                    <div>
                        <label for="typeColor" class="label">{{ __('app.types.color') }}</label>
                        @php
                            $presetColors = $this->colorOptions;
                        @endphp
                        <x-select
                                  iconOnly
                                  wire:model="color"
                                  :placeholder="__('app.common.select')"
                                  :options="$presetColors" />
                    </div>
                </div>

                <div class="my-5">
                    <label class="label">{{ __('app.types.preview') }}</label>
                    <div class="tag-chip inline-flex" style="--tag-color: {{ $this->color ?: '#e2e8f0' }};">
                        @if ($this->emoji) <span class="mr-1">{{ $this->emoji }}</span> @endif
                        <span>{{ $this->name ?: __('app.types.name_placeholder') }}</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-6 py-4">
                <button type="button" class="btn btn-ghost btn-sm" wire:click="closeModal">
                    {{ __('app.board.cancel') }}
                </button>
                <button type="button" class="btn btn-primary btn-sm" wire:click="saveType">
                    <i data-lucide="{{ $editingTypeId ? 'check' : 'plus' }}" class="size-4"></i>
                    {{ $editingTypeId ? __('app.types.save') : __('app.types.create') }}
                </button>
            </div>
        </div>
    </div>
</div>