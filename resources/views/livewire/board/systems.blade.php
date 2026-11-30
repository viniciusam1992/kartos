<div class="mx-auto w-full max-w-3xl">
    <div class="mb-6 flex w-screen flex-wrap items-start justify-between gap-3 px-4 sm:px-6 ml-[calc(50%-50vw)]">
        <div class="min-w-0">
        <div class="mb-1 flex items-center gap-2">
            <a href="{{ route('boards.show', $board) }}" class="back-link" aria-label="{{ __('app.board.back_to_boards') }}">
                <i data-lucide="arrow-left" class="size-4"></i>
            </a>
            <div class="min-w-0">
            <h4 class="text-2xl font-bold text-slate-900">{{ __('app.systems.title') }}</h4>
                <p class="mt-1 text-sm text-slate-500">{{ __('app.systems.subtitle', ['name' => $board->name]) }}</p>
            </div>
        </div>
    </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <button type="button" class="btn btn-primary btn-sm" wire:click="openCreateModal">
                <i data-lucide="plus" class="size-4"></i>
                {{ __('app.systems.new_system') }}
            </button>
            <x-board-settings-menu :board="$board" />
        </div>
    </div>

    {{-- Systems list --}}
    <div class="card overflow-hidden">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
            <div class="icon-chip h-7 w-7">
                <i data-lucide="server" class="size-3.5"></i>
            </div>
            <h6 class="font-bold text-slate-900">{{ __('app.systems.heading') }}
                <span class="font-normal text-slate-400">({{ $this->systems->count() }})</span>
            </h6>
        </div>

        @if ($this->systems->isEmpty())
            <div class="py-12 text-center">
                <div class="empty-icon mb-3">
                    <i data-lucide="server" class="size-5"></i>
                </div>
                <p class="text-sm text-slate-500">{{ __('app.systems.no_systems') }}</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($this->systems as $system)
                    <div class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="tag-chip card-pill-system inline-flex" style="--tag-color: {{ $system->color }};">
                            @if ($system->iconUrl())
                                <img src="{{ $system->iconUrl() }}" alt="{{ $system->name }}" class="size-3 object-contain">
                            @elseif ($system->emoji)
                                <span>{{ $system->emoji }}</span>
                            @endif
                            <span>{{ $system->name }}</span>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            <button type="button" class="btn btn-sm btn-ghost px-1.5" aria-label="{{ __('app.systems.edit') }}"
                                    wire:click="openEditModal({{ $system->id }})">
                                <i data-lucide="pencil" class="size-4"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-danger-ghost px-1.5" aria-label="{{ __('app.systems.delete') }}"
                                    x-data
                                    @click="$confirm('{{ js_quote(__('app.systems.confirm_delete', ['name' => $system->name])) }}').then(ok => ok && $wire.deleteSystem({{ $system->id }}))">
                                <i data-lucide="trash-2" class="size-4"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- System Modal --}}
    <div x-data="modalScroll(['$wire.showSystemModal'])"
         x-show="$wire.showSystemModal"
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
         aria-label="{{ $editingSystemId ? __('app.systems.edit_system') : __('app.systems.new_system') }}">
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
                        <i data-lucide="{{ $editingSystemId ? 'pencil' : 'server-plus' }}" class="size-4.5"></i>
                    </div>
                    {{ $editingSystemId ? __('app.systems.edit_system') : __('app.systems.new_system') }}
                </h5>
                <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}"
                        wire:click="closeModal">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>

            <div class="px-6 py-5">
                <div class="mb-4">
                    <label for="systemName" class="label">{{ __('app.systems.name') }} <span class="text-red-500">*</span></label>
                    <input type="text" wire:model.live="name" id="systemName"
                           class="input @error('name') input-error @enderror"
                           placeholder="{{ __('app.systems.name_placeholder') }}" required autofocus>
                    @error('name') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                </div>

                @php
                    $iconUrl = null;
                    if (is_object($newSystemIcon)) {
                        $iconUrl = $newSystemIcon->temporaryUrl();
                    } elseif ($systemIcon) {
                        $iconUrl = asset('storage/favicons/'.$systemIcon);
                    }
                @endphp

                <div class="mb-4">
                    <label class="label">{{ __('app.systems.icon') }}</label>
                    <div class="flex items-center gap-3">
                        <div class="icon-chip h-12 w-12 shrink-0 overflow-hidden rounded-xl">
                            @if ($iconUrl)
                                <img src="{{ $iconUrl }}" alt="{{ $name }}" class="h-full w-full object-contain">
                            @else
                                <i data-lucide="image" class="size-5"></i>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <label for="systemIconInput"
                                       class="btn btn-ghost btn-sm shrink-0 cursor-pointer px-2.5 py-1">
                                    <i data-lucide="upload" class="size-3.5"></i>
                                    {{ $iconUrl ? __('app.systems.change_icon') : __('app.systems.upload_icon') }}
                                </label>
                                <input type="file" id="systemIconInput"
                                       accept="image/png,image/jpeg,image/webp,image/gif"
                                       wire:model="newSystemIcon" class="sr-only">
                                @if ($iconUrl)
                                    <button type="button"
                                            class="btn btn-ghost btn-sm shrink-0 px-2.5 py-1 text-red-600 hover:bg-red-50"
                                            wire:click="removeSystemIcon">
                                        <i data-lucide="trash-2" class="size-3.5"></i>
                                        {{ __('app.systems.remove_icon') }}
                                    </button>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-400">{{ __('app.systems.icon_hint') }}</p>
                            <div wire:loading wire:target="newSystemIcon"
                                 class="mt-0.5 text-xs font-medium text-kanban-primary">
                                {{ __('app.systems.uploading') }}…
                            </div>
                            @error('newSystemIcon') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="systemColor" class="label">{{ __('app.systems.color') }}</label>
                    @php
                        $presetColors = $this->colorOptions;
                    @endphp
                    <x-select
                              iconOnly
                              wire:model="color"
                              :placeholder="__('app.common.select')"
                              :options="$presetColors" />
                </div>

                <div class="mb-5">
                    <label class="label">{{ __('app.systems.preview') }}</label>
                    <div class="tag-chip card-pill-system inline-flex" style="--tag-color: {{ $this->color ?: '#e2e8f0' }};">
                        @if ($iconUrl)
                            <img src="{{ $iconUrl }}" alt="{{ $name }}" class="size-3 object-contain">
                        @endif
                        <span>{{ $this->name ?: __('app.systems.name_placeholder') }}</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-6 py-4">
                <button type="button" class="btn btn-ghost btn-sm" wire:click="closeModal">
                    {{ __('app.board.cancel') }}
                </button>
                <button type="button" class="btn btn-primary btn-sm" wire:click="saveSystem">
                    <i data-lucide="{{ $editingSystemId ? 'check' : 'plus' }}" class="size-4"></i>
                    {{ $editingSystemId ? __('app.systems.save') : __('app.systems.create') }}
                </button>
            </div>
        </div>
    </div>
</div>