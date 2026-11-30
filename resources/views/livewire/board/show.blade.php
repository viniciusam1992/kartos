@php
    $boardWallpaper = $board->wallpaper && $board->wallpaper !== 'none' ? $board->wallpaper : null;
    $darkWallpaper = in_array($boardWallpaper, ['ocean', 'sunset', 'forest', 'midnight'], true)
        || $board->wallpaper_is_dark;
@endphp

@push('head')
    @if ($boardWallpaper === 'custom' && $board->wallpaper_image_path)
        {{-- Sem isto o navegador so descobre a imagem dentro do x-init, depois
             que o bundle JS baixou e o Alpine subiu. --}}
        <link rel="preload" as="image" fetchpriority="high" href="{{ $board->wallpaperImageUrl() }}">
    @endif
@endpush

<div x-data x-init="Alpine.store('mentions', { names: @js($mentionNames) }); Alpine.store('mentionUsers', @js($boardMemberOptions ?? []));" class="flex min-h-0 flex-1 flex-col">
    {{-- Script de parse, e nao x-init: so precisa estar valendo antes do board ser
         montado. Dentro do x-init ele rodava depois que o bundle JS baixava, e ate
         la o documento transbordava, o Chrome abria a barra de rolagem, e o 100vw
         do board e do cabecalho (que conta a barra) ficava 15px mais largo que o
         pai, deslocando tudo -7,5px ate o fim do carregamento. --}}
    {{-- Funcao, e nao script que roda uma vez: o Livewire substitui o HTML
         no morph mas nao re-executa <script> injetado, entao trocar o papel de
         parede atualizava o banco e so aparecia no F5. O Show.php chama esta
         funcao depois de cada mutacao. --}}
    <script>
        window.kanbanApplyWallpaper = function (wallpaper, imageUrl) {
            document.body.classList.add('board-page');
            document.body.classList.remove('wp-none', 'wp-ocean', 'wp-sunset', 'wp-forest', 'wp-midnight', 'wp-lavender', 'wp-candy', 'wp-mint', 'wp-gold');

            if (wallpaper === 'custom' && imageUrl) {
                document.body.style.backgroundImage = 'url(' + imageUrl + ')';
                document.body.style.backgroundSize = 'cover';
                document.body.style.backgroundPosition = 'center';
            } else {
                document.body.style.backgroundImage = '';
                document.body.style.backgroundSize = '';
                document.body.style.backgroundPosition = '';
                if (wallpaper) {
                    document.body.classList.add('wp-' + wallpaper);
                }
            }
        };
        window.kanbanApplyWallpaper(@js($boardWallpaper), @js($board->wallpaperImageUrl()));
    </script>
    {{-- Page Header --}}
    <div class="mb-6 flex w-screen flex-wrap items-start justify-between gap-3 px-4 sm:px-6 ml-[calc(50%-50vw)]">
        <div class="min-w-0">
            <div class="mb-1 flex items-center gap-2">
                <a href="{{ route('dashboard') }}" class="back-link hidden md:inline-flex {{ $darkWallpaper ? 'text-white/70 hover:bg-white/10 hover:text-white' : '' }}" aria-label="{{ __('app.board.back_to_boards') }}">
                    <i data-lucide="arrow-left" class="size-4"></i>
                </a>
                <div class="min-w-0">
                    <h4 class="truncate text-2xl font-bold {{ $darkWallpaper ? 'text-white' : 'text-slate-900' }}">{{ $board->name }}</h4>
                    @if ($board->description)
                        <p class="mt-1 truncate text-sm {{ $darkWallpaper ? 'text-white/75' : 'text-slate-500' }}">{{ $board->description }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($board->columns->isNotEmpty() && $board->userCan(auth()->user(), \App\Enums\BoardPermission::CREATE_CARD))
                <button type="button" class="btn btn-primary btn-sm"
                        @click="$wire.$island('cardModal').openCreateCard(); $dispatch('card-modal-open')">
                    <i data-lucide="plus" class="size-4"></i> {{ __('app.board.add_task') }}
                </button>
            @endif
            @if ($board->columns->isNotEmpty() && $board->isAdmin(auth()->user()))
                <button type="button" class="btn btn-primary btn-sm"
                        @click="$wire.openCreateVersion(); $dispatch('version-modal-open')">
                    <i data-lucide="package" class="size-4"></i> {{ __('app.board.add_version') }}
                </button>
            @endif
            @if ($board->isAdmin(auth()->user()))
                <button type="button" class="btn btn-outline btn-sm"
                        @click="$wire.$island('listModal').openCreateListModal(); $dispatch('list-modal-open')">
                    <i data-lucide="layers" class="size-4"></i> {{ __('app.board.new_list') }}
                </button>
                @if ($board->isAdmin(auth()->user()))
                <span class="mx-1 h-5 w-px bg-slate-300" aria-hidden="true"></span>
                <div class="relative max-sm:static" x-data="{ archivedOpen: false }" @click.outside="archivedOpen = false">
                    <button type="button" @click="archivedOpen = !archivedOpen"
                            class="btn btn-outline btn-sm"
                            :class="archivedOpen ? 'border-kanban-primary text-kanban-primary' : ''"
                            aria-haspopup="menu" :aria-expanded="archivedOpen.toString()">
                        <i data-lucide="archive" class="size-4"></i>
                        <span class="hidden md:inline">{{ __('app.board.archived_menu') }}</span>
                        <i data-lucide="chevron-down" class="size-3"></i>
                    </button>
                    <div x-show="archivedOpen" x-cloak x-transition.opacity.duration.100ms
                         @click="archivedOpen = false"
                         class="absolute right-0 z-30 mt-1 min-w-52 overflow-hidden rounded-xl border border-slate-200 bg-white p-1 shadow-kanban-float max-sm:right-3"
                         role="menu" aria-label="{{ __('app.board.archived_menu') }}">
                        <button type="button" @click="$dispatch('archived-cards-open')" wire:click="openArchivedCards"
                                class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-100">
                            <i data-lucide="archive" class="size-4 text-slate-400"></i>
                            <span>{{ __('app.board.archived_cards') }}</span>
                        </button>
                        <button type="button" @click="$dispatch('archived-lists-open')" wire:click="openArchivedColumns"
                                class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-100">
                            <i data-lucide="list-tree" class="size-4 text-slate-400"></i>
                            <span>{{ __('app.board.archived_lists') }}</span>
                        </button>
                        <button type="button" @click="$dispatch('archived-versions-open')" wire:click="openArchivedVersions"
                                class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-100">
                            <i data-lucide="package" class="size-4 text-slate-400"></i>
                            <span>{{ __('app.board.archived_versions') }}</span>
                        </button>
                    </div>
                </div>
                @endif
            @endif
                @if (auth()->user()->can('manageWallpaper', $board))
                <div class="relative max-sm:static" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open"
                            class="btn btn-outline btn-sm"
                            :class="open ? 'border-kanban-primary text-kanban-primary' : ''"
                            aria-label="{{ __('app.board.wallpaper') }}" aria-haspopup="dialog"
                            :aria-expanded="open.toString()">
                        <i data-lucide="image" class="size-4"></i>
                        <span class="hidden lg:inline">{{ __('app.board.wallpaper') }}</span>
                        <i data-lucide="chevron-down" class="size-3"></i>
                    </button>
                    <div x-show="open" x-cloak
                         x-transition.opacity.duration.100ms
                         role="dialog" aria-label="{{ __('app.board.wallpaper') }}"
                         class="absolute right-0 z-30 mt-2 w-72 rounded-2xl border border-slate-200 bg-white p-3 shadow-kanban-float max-sm:right-3">
                        <div class="mb-2 px-0.5 text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                            {{ __('app.board.wallpaper') }}
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($this->wallpaperOptions as $key => $label)
                                <button type="button"
                                        wire:click="setWallpaper('{{ $key }}')"
                                        @click="open = false"
                                        class="group flex flex-col gap-1"
                                        aria-pressed="true">
                                    <span class="board-wallpaper-swatch wp-{{ $key }} {{ $board->wallpaper === $key ? 'is-selected' : '' }}"
                                          aria-hidden="true"></span>
                                    <span class="truncate text-center text-[0.7rem] font-medium leading-tight text-slate-500">{{ $label }}</span>
                                </button>
                            @endforeach
                        </div>
                        <div class="mt-3 border-t border-slate-100 pt-3">
                            @if ($board->wallpaper_image_path)
                                <div class="relative mb-2 overflow-hidden rounded-xl">
                                    <img src="{{ $board->wallpaperImageUrl() }}" alt="{{ __('app.board.wallpaper_custom') }}"
                                         class="h-14 w-full object-cover {{ $board->wallpaper === 'custom' ? 'ring-2 ring-kanban-primary' : '' }}" />
                                    @if ($board->wallpaper === 'custom')
                                        <span class="absolute right-1 top-1 rounded-md bg-black/60 px-1.5 py-0.5 text-[0.65rem] font-semibold text-white">
                                            <i data-lucide="check" class="inline size-3"></i>
                                        </span>
                                    @endif
                                </div>
                            @endif
                            <div x-data="wallpaperUpload()" data-too-large-msg="{{ __('app.board.wallpaper_too_large') }}">
                                <input type="file" x-ref="fileInput" class="hidden" accept="image/*" @change="handleWallpaper($event)">
                                <button type="button" @click="$refs.fileInput.click()" x-show="!processing && !uploading"
                                        class="flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 px-3 py-2 text-sm font-medium text-slate-500 shadow-sm transition hover:border-kanban-primary hover:bg-kanban-primary-light/40 hover:text-kanban-primary">
                                    <i data-lucide="image-plus" class="size-4"></i>
                                    {{ __('app.board.wallpaper_upload') }}
                                </button>
                                <div x-show="processing || uploading" x-cloak x-transition.opacity
                                     class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500">
                                    <i data-lucide="loader-circle" class="size-4 animate-spin"></i>
                                    <span x-text="processing ? '{{ __('app.board.attachment_processing') }}' : '{{ __('app.board.wallpaper_uploading') }}'"></span>
                                </div>
                                @if ($board->wallpaper_image_path)
                                    <button type="button" wire:click="removeWallpaperImage" @click="open = false"
                                            class="mt-2 flex w-full items-center justify-center gap-2 rounded-xl px-3 py-1.5 text-sm font-medium text-red-500 transition hover:bg-red-50">
                                        <i data-lucide="trash-2" class="size-4"></i>
                                        {{ __('app.board.wallpaper_remove') }}
                                    </button>
                                @endif
                                @error('newWallpaper') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            @endif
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
                         x-transition.opacity.duration.100ms
                         class="absolute right-0 z-30 mt-2 w-60 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-kanban-float max-sm:right-3"
                         role="menu">
                        @php
                            $u = auth()->user();
                            $canConfig = $board->userCan($u, \App\Enums\BoardPermission::MANAGE_TAGS) || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_SYSTEMS) || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_PRIORITIES) || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_TYPES) || $board->userCan($u, \App\Enums\BoardPermission::VIEW_REPORTS);
                            $canPeople = $board->userCan($u, \App\Enums\BoardPermission::MANAGE_MEMBERS) || $board->userCan($u, \App\Enums\BoardPermission::MANAGE_PERMISSIONS);
                            $canEditBoard = $u->can('update', $board);
                            $canBoardGroup = $canPeople || $canEditBoard;
                        @endphp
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
                        @if ($canConfig && $canBoardGroup)
                            <div class="my-1 h-px bg-slate-200" role="separator"></div>
                        @endif
                        @if ($canBoardGroup)
                            @if ($canPeople)
                                <a href="{{ route('boards.members', $board) }}" role="menuitem" @click="open = false"
                                   class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-[var(--kanban-ink)] transition hover:bg-slate-100">
                                    <i data-lucide="users" class="size-4 text-slate-500"></i> {{ __('app.members.title') }}
                                </a>
                            @endif
                            @if ($canEditBoard)
                                <button type="button" role="menuitem" @click="open = false; $wire.openBoardEdit()"
                                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-medium text-[var(--kanban-ink)] transition hover:bg-slate-100">
                                    <i data-lucide="pencil" class="size-4 text-slate-500"></i> {{ __('app.dashboard.edit_board') }}
                                </button>
                            @endif
                        @endif
                        @if ($canConfig || $canBoardGroup)
                            <div class="my-1 h-px bg-slate-200" role="separator"></div>
                        @endif
                        <div x-data="compactCards">
                            <button type="button" role="menuitemcheckbox" @click="toggle()"
                                    class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-medium text-[var(--kanban-ink)] transition hover:bg-slate-100"
                                    :aria-checked="on.toString()">
                                <i data-lucide="rows-3" class="size-4 text-slate-500"></i>
                                {{ __('app.board.compact_cards') }}
                                <i data-lucide="check" class="ml-auto size-4 text-kanban-primary" x-show="on" x-cloak></i>
                            </button>
                        </div>
                    </div>
                </div>
        </div>
    </div>

    {{-- Kanban Board --}}
    <div class="kanban-board" x-data="kanbanDrag()" @mousedown="startScrollDrag($event)" @pointerdown="startCardDrag($event)">
        @foreach ($board->columns->sortBy('position') as $column)
            <div class="kanban-column"
                 wire:key="column-{{ $column->id }}"
                 data-column-id="{{ $column->id }}">

                {{-- Column Header --}}
                <div class="kanban-column-header">
                    <span class="flex min-w-0 items-center gap-2">
                        @if ($column->emoji) <span class="text-base">{{ $column->emoji }}</span> @endif
                        <span class="truncate">{{ $column->name }}</span>
                    </span>

                    @if ($board->userCan(auth()->user(), \App\Enums\BoardPermission::EDIT_COLUMN)
                        || $board->userCan(auth()->user(), \App\Enums\BoardPermission::DELETE_COLUMN))
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" @click="open = !open"
                                    class="flex h-6 w-6 items-center justify-center rounded-md text-slate-500 transition hover:bg-black/10 hover:text-slate-800"
                                    aria-label="{{ __('app.board.column_actions') }}" aria-haspopup="menu"
                                    :aria-expanded="open.toString()">
                                <i data-lucide="ellipsis" class="size-4"></i>
                            </button>
                            <div x-show="open" x-cloak
                                 x-transition.opacity.duration.100ms
                                 @click="open = false"
                                 class="absolute right-0 top-8 z-30 min-w-44 w-max max-w-xs rounded-lg border border-slate-200 bg-white p-1 shadow-lg">
                                @if ($board->userCan(auth()->user(), \App\Enums\BoardPermission::EDIT_COLUMN) && ! $loop->first)
                                    <button type="button" wire:click="moveColumn({{ $column->id }}, 'left')"
                                            class="flex w-full items-center gap-2 whitespace-nowrap rounded-md px-2.5 py-1.5 text-left text-sm text-slate-700 transition hover:bg-slate-100">
                                        <i data-lucide="chevron-left" class="size-3.5 shrink-0"></i> {{ __('app.board.move_column_left') }}
                                    </button>
                                @endif
                                @if ($board->userCan(auth()->user(), \App\Enums\BoardPermission::EDIT_COLUMN) && ! $loop->last)
                                    <button type="button" wire:click="moveColumn({{ $column->id }}, 'right')"
                                            class="flex w-full items-center gap-2 whitespace-nowrap rounded-md px-2.5 py-1.5 text-left text-sm text-slate-700 transition hover:bg-slate-100">
                                        <i data-lucide="chevron-right" class="size-3.5 shrink-0"></i> {{ __('app.board.move_column_right') }}
                                    </button>
                                @endif
                                @if ($board->userCan(auth()->user(), \App\Enums\BoardPermission::EDIT_COLUMN))
                                    <div class="my-1 border-t border-slate-100"></div>
                                    <button type="button" wire:click="startEditColumn({{ $column->id }})"
                                            class="flex w-full items-center gap-2 whitespace-nowrap rounded-md px-2.5 py-1.5 text-left text-sm text-slate-700 transition hover:bg-slate-100">
                                        <i data-lucide="pencil" class="size-3.5 shrink-0"></i> {{ __('app.board.rename') }}
                                    </button>
                                @endif
                                @if ($board->userCan(auth()->user(), \App\Enums\BoardPermission::EDIT_COLUMN))
                                    <div class="my-1 border-t border-slate-100"></div>
                                    <button type="button" wire:click="toggleColumnAutoSort({{ $column->id }})"
                                            class="flex w-full items-center gap-2 whitespace-nowrap rounded-md px-2.5 py-1.5 text-left text-sm text-slate-700 transition hover:bg-slate-100">
                                        <i data-lucide="list-ordered" class="size-3.5 shrink-0"></i> {{ __('app.board.auto_sort_priority') }}
                                        @if ($column->auto_sort_priority)
                                            <i data-lucide="check" class="ml-auto size-3.5 shrink-0 text-[#3badbc]"></i>
                                        @endif
                                    </button>
                                @endif
                                @if ($board->userCan(auth()->user(), \App\Enums\BoardPermission::EDIT_COLUMN))
                                    <div class="my-1 border-t border-slate-100"></div>
                                    <button type="button" wire:click="startEditColumnAutomation({{ $column->id }})"
                                            class="flex w-full items-center gap-2 whitespace-nowrap rounded-md px-2.5 py-1.5 text-left text-sm text-slate-700 transition hover:bg-slate-100">
                                        <i data-lucide="zap" class="size-3.5 shrink-0"></i> {{ __('app.automation.manage') }}
                                        @if ($column->automations->isNotEmpty())
                                            <span class="ml-auto rounded-full bg-[#3badbc]/15 px-1.5 text-[0.65rem] font-bold text-[#3badbc]">{{ $column->automations->count() }}</span>
                                        @endif
                                    </button>
                                @endif
                                @if ($board->userCan(auth()->user(), \App\Enums\BoardPermission::DELETE_COLUMN))
                                    <div class="my-1 border-t border-slate-100"></div>
                                    <button type="button"
                                            class="flex w-full items-center gap-2 whitespace-nowrap rounded-md px-2.5 py-1.5 text-left text-sm text-amber-600 transition hover:bg-amber-50"
                                            x-data
                                            @click="$confirm('{{ js_quote(__('app.board.confirm_archive_list')) }}').then(ok => ok && $wire.archiveColumn({{ $column->id }}))">
                                        <i data-lucide="archive" class="size-3.5 shrink-0"></i> {{ __('app.board.archive_list') }}
                                    </button>
                                    <div class="my-1 border-t border-slate-100"></div>
                                    <button type="button"
                                            class="flex w-full items-center gap-2 whitespace-nowrap rounded-md px-2.5 py-1.5 text-left text-sm text-amber-600 transition hover:bg-amber-50"
                                            x-data
                                            @click="$confirm('{{ js_quote(__('app.board.confirm_archive_column_cards', ['name' => $column->name])) }}').then(ok => ok && $wire.archiveColumnCards({{ $column->id }}))">
                                        <i data-lucide="archive" class="size-3.5 shrink-0"></i> {{ __('app.board.archive_all_cards') }}
                                    </button>
                                @endif
                                @if ($board->userCan(auth()->user(), \App\Enums\BoardPermission::DELETE_COLUMN))
                                    <div class="my-1 border-t border-slate-100"></div>
                                    <button type="button"
                                            class="flex w-full items-center gap-2 whitespace-nowrap rounded-md px-2.5 py-1.5 text-left text-sm text-red-500 transition hover:bg-red-50"
                                            x-data
                                            @click="$confirm('{{ js_quote(__('app.board.confirm_delete_column', ['name' => $column->name])) }}').then(ok => ok && $wire.deleteColumn({{ $column->id }}))">
                                        <i data-lucide="trash-2" class="size-3.5 shrink-0"></i> {{ __('app.board.delete') }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Cards --}}
                <div class="kanban-column-cards"
                     wire:ignore.self>
                    @php
                        $columnCards = $column->auto_sort_priority
                            ? $column->cards->sortBy(fn ($c) => [($c->is_version ? -1 : ($c->priority?->sort ?? PHP_INT_MAX)), $c->position])->values()
                            : $column->cards->sortBy(fn ($c) => [($c->is_version ? 0 : 1), $c->position])->values();
                        $canEditBoardCards = $board->isAdmin(auth()->user()) || $board->userCan(auth()->user(), \App\Enums\BoardPermission::EDIT_CARD);
                    @endphp
                    @foreach ($columnCards as $card)
                        <a href="{{ route('boards.cards.show', [$board, $card]) }}"
                           class="kanban-card {{ $card->is_done ? 'card-done' : '' }} {{ $card->is_version ? 'is-version' : '' }}"
                           :class="$wire.editingCardId === {{ $card->id }} && 'kanban-dropzone'"
                           wire:key="card-{{ $card->id }}"
                           data-card-id="{{ $card->id }}"
                           data-can-move="{{ (($board->isAdmin(auth()->user()) || $board->userCan(auth()->user(), \App\Enums\BoardPermission::MOVE_CARD_ANY) || $card->assignees->contains('id', auth()->id()) || $card->testers->contains('id', auth()->id())) ? 'true' : 'false') }}"
                           @click.prevent="{{ $card->is_version ? '$wire.openEditVersion('.$card->id.'); $dispatch(\'version-modal-open\')' : '$wire.$island(\'cardModal\').openEditCard('.$card->id.'); $dispatch(\'card-modal-open\')' }}">
                            @php
                                $testers = $card->testers->values();
                                $developers = $card->assignees->values();

                                $people = $testers->map(fn ($u) => ['user' => $u, 'role' => 'tester'])
                                    ->concat($developers->map(fn ($u) => ['user' => $u, 'role' => 'dev']))
                                    ->values();

                                $firstDev = $people->firstWhere('role', 'dev');
                                $others = $firstDev === null
                                    ? $people
                                    : $people->filter(fn ($p) => $p !== $firstDev)->values();

                                $visiblePeople = $others->take(2)
                                    ->when($firstDev !== null, fn ($c) => $c->push($firstDev))
                                    ->values();
                                /* Compara pelo par usuario+papel, e nao so pelo id:
                                   quem e tester e developer ao mesmo tempo entra
                                   duas vezes em people, e uma entrada por papel
                                   e o que o card mostra. */
                                $visibleKeys = $visiblePeople
                                    ->map(fn ($p) => $p['user']->id . ':' . $p['role'])
                                    ->all();
                                $hiddenPeople = $people->reject(
                                    fn ($p) => in_array($p['user']->id . ':' . $p['role'], $visibleKeys)
                                )->values();
                                $extraCount = $people->count() - $visiblePeople->count();
                            @endphp
                            <span class="card-title block text-sm font-semibold leading-snug text-[var(--kanban-ink)]">
                                {{ $card->title }}
                            </span>
                            @if ($card->is_version)
                                <span class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-kanban-primary/10 px-2 py-0.5 text-xs font-semibold text-kanban-primary">
                                    <i data-lucide="package" class="size-3"></i>
                                    {{ __('app.board.version_badge') }}
                                </span>
                            @endif
                            @php
                                $pillPriority = $card->priority
                                    ? ['name' => $card->priority->name, 'color' => $card->priority->color]
                                    : null;
                                $pillType = $card->type
                                    ? ['name' => $card->type->name, 'color' => $card->type->color, 'emoji' => $card->type->emoji]
                                    : null;
                                $pillSystem = $card->system
                                    ? ['name' => $card->system->name, 'color' => $card->system->color, 'emoji' => $card->system->emoji, 'icon' => $card->system->iconUrl()]
                                    : null;
                                $pillTags = $card->tags
                                    ->map(fn ($tag) => ['name' => $tag->name, 'color' => $tag->color, 'emoji' => $tag->emoji])
                                    ->all();
                            @endphp
                            <x-card-pills :priority="$pillPriority"
                                          :type="$pillType"
                                          :system="$pillSystem"
                                          :tags="$pillTags" />
                            <div class="mt-3 flex items-center gap-1.5">
                                @unless ($card->is_version)
                                    @if ($card->start_date)
                                        <span class="date-pill flex-1 justify-center"
                                              title="{{ __('app.board.start_date') }}">
                                            <i data-lucide="calendar-clock" class="size-3"></i>
                                            {{ $card->start_date->format('d/m/Y') }}
                                        </span>
                                    @else
                                        <span class="date-pill date-pill-empty flex-1 justify-center"
                                              title="{{ __('app.board.start_date') }}">
                                            <i data-lucide="calendar-clock" class="size-3"></i>
                                            __/__/____
                                        </span>
                                    @endif
                                @endunless
                                @if ($card->due_date)
                                    <span @class(['date-pill', 'flex-1', 'justify-center', 'date-pill-late' => $card->due_date->lt(today()) && ! $card->is_done])
                                          title="{{ __('app.board.due_date') }}">
                                        <i data-lucide="calendar" class="size-3"></i>
                                        {{ $card->due_date->format('d/m/Y') }}
                                    </span>
                                @else
                                    <span class="date-pill date-pill-empty flex-1 justify-center"
                                          title="{{ __('app.board.due_date') }}">
                                        <i data-lucide="calendar" class="size-3"></i>
                                        __/__/____
                                    </span>
                                @endif
                            </div>
                            <div class="mt-3 flex items-center justify-between gap-1.5">
                                <div class="flex flex-wrap items-center gap-1">
                                    @if ($card->attachments_count > 0)
                                        <span class="card-meta-pill" title="{{ __('app.board.attachments') }}">
                                            <i data-lucide="paperclip" class="size-3"></i>
                                            {{ $card->attachments_count }}
                                        </span>
                                    @endif
                                    @if ($card->comments_count > 0)
                                        <span class="card-meta-pill" title="{{ __('app.board.comments') }}">
                                            <i data-lucide="message-square" class="size-3"></i>
                                            {{ $card->comments_count }}
                                        </span>
                                    @endif
                                    @if ($card->checklistItems->isNotEmpty())
                                        @php
                                            $checklistDone = $card->checklistItems->where('is_done', true)->count();
                                            $checklistTotal = $card->checklistItems->count();
                                        @endphp
                                        <span class="card-meta-pill {{ $checklistDone === $checklistTotal ? 'card-meta-pill-done' : '' }}" title="{{ __('app.board.checklist') }}">
                                            <i data-lucide="list-checks" class="size-3"></i>
                                            {{ $checklistDone }}/{{ $checklistTotal }}
                                        </span>
                                    @endif
                                </div>
                                @if ($people->isNotEmpty())
                                    <div class="relative shrink-0" x-data="{ peopleOpen: false }">
                                        <div class="flex items-center -space-x-2">
                                            @if ($extraCount > 0)
                                                <span role="button" tabindex="0"
                                                      class="avatar-circle avatar-count h-6 w-6 cursor-default border-2 border-slate-300"
                                                      style="width:36px!important;height:36px!important"
                                                      title="{{ __('app.board.more_people', ['count' => $people->count()]) }}"
                                                      :aria-expanded="peopleOpen.toString()"
                                                      @mouseenter="peopleOpen = true"
                                                      @mouseleave="peopleOpen = false"
                                                      @focus="peopleOpen = true"
                                                      @blur="peopleOpen = false"
                                                      @keydown.escape="peopleOpen = false">+{{ $extraCount }}</span>
                                            @endif
                                            @foreach ($visiblePeople as $person)
                                                <x-avatar :user="$person['user']" size="h-6 w-6"
                                                          style="width:36px!important;height:36px!important"
                                                          :variant="$person['role'] === 'dev' ? 'kanban' : 'gray'"
                                                          :class="$person['role'] === 'dev' ? 'border-2 border-kanban-primary' : 'border-2 border-slate-300'"
                                                          :title="$person['role'] === 'tester'
                                                              ? $person['user']->name . ' (' . __('app.board.testers') . ')'
                                                              : $person['user']->name" />
                                            @endforeach
                                        </div>
                                        @if ($extraCount > 0)
                                            <div x-show="peopleOpen" x-cloak
                                                 @mouseenter="peopleOpen = true"
                                                 @mouseleave="peopleOpen = false"
                                                 @click.stop
                                                 x-transition:enter="transition ease-out duration-150"
                                                 x-transition:enter-start="translate-y-1 opacity-0"
                                                 x-transition:enter-end="translate-y-0 opacity-100"
                                                 x-transition:leave="transition ease-in duration-100"
                                                 x-transition:leave-start="translate-y-0 opacity-100"
                                                 x-transition:leave-end="translate-y-1 opacity-0"
                                                 class="assign-popover p-1.5 {{ $loop->last ? 'assign-popover-up' : '' }}"
                                                 style="left: auto; right: 0; min-width: 0; width: max-content; max-width: none;">
                                                <div class="grid grid-cols-3 gap-1">
                                                    @foreach ($hiddenPeople as $person)
                                                        <x-avatar :user="$person['user']" size="h-6 w-6"
                                                                  style="width:36px!important;height:36px!important"
                                                                  :variant="$person['role'] === 'dev' ? 'kanban' : 'gray'"
                                                                  :class="$person['role'] === 'dev' ? 'border-2 border-kanban-primary' : 'border-2 border-slate-300'"
                                                                  :title="$person['role'] === 'tester'
                                                                      ? $person['user']->name . ' (' . __('app.board.testers') . ')'
                                                                      : $person['user']->name" />
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <span class="avatar-pick avatar-pick-add shrink-0 cursor-default opacity-60" style="width:36px;height:36px" aria-hidden="true">
                                        <i data-lucide="user" class="size-3.5"></i>
                                    </span>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach

        {{-- Empty State: No columns yet --}}
        @if ($board->columns->isEmpty() && $board->isAdmin(auth()->user()))
            <div class="empty-state">
                <div class="empty-icon">
                    <i data-lucide="layout-list" class="size-7"></i>
                </div>
                <h5 class="mb-1.5 text-lg font-bold text-slate-900">{{ __('app.board.no_columns') }}</h5>
                <p class="mb-0 text-sm text-slate-500">{{ __('app.board.add_first_list_hint') }}</p>
                <button type="button" class="btn btn-primary btn-sm mt-5"
                        @click="$wire.$island('listModal').openCreateListModal(); $dispatch('list-modal-open')">
                    <i data-lucide="plus" class="size-4"></i> {{ __('app.board.new_list') }}
                </button>
            </div>
        @endif
    </div>

    {{-- List Creation Modal --}}
    @island(name: 'listModal', always: true)
    <div x-data="modalScroll(['$wire.showListModal'])"
         @list-modal-open.window="showModal()"
         x-show="!fechado && (opening || $wire.showListModal)"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ __('app.board.new_list') }}">
        <div class="modal-backdrop"></div>

        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <form @submit.prevent="$wire.createColumn()">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                        <h5 class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                            <div class="icon-chip h-9 w-9">
                                <i data-lucide="layers" class="size-4.5"></i>
                            </div>
                            {{ __('app.board.new_list') }}
                        </h5>
                        <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}"
                                @click="hideModal(); $wire.$island('listModal').closeListModal()">
                            <i data-lucide="x" class="size-5"></i>
                        </button>
                    </div>

                    <div class="px-6 py-5">
                        <label for="listName" class="label">{{ __('app.board.column_name_placeholder') }} <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="newColumnName" id="listName"
                               class="input @error('newColumnName') input-error @enderror"
                               placeholder="{{ __('app.board.list_name_placeholder') }}"
                               autofocus required>
                        @error('newColumnName') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror

                        <div class="mt-4">
                            <label for="newColumnEmoji" class="label">{{ __('app.board.emoji') }}</label>
                            @php
                                $presetEmojis = $this->emojiOptions;
                            @endphp
                            <x-select iconOnly wire:model="newColumnEmoji"
                                      :placeholder="__('app.board.no_emoji')"
                                      none
                                      :none-label="__('app.board.no_emoji')"
                                      :options="$presetEmojis" />
                        </div>

                        @if ($this->board->columns->isNotEmpty())
                            <div class="mt-4">
                                <label for="newColumnAfterId" class="label">{{ __('app.board.column_after') }}</label>
                                @php
                                    $columnOptions = $this->board->columns
                                        ->sortBy('position')
                                        ->map(fn ($col) => ['value' => $col->id, 'label' => ($col->emoji ? $col->emoji . ' ' : '') . $col->name])
                                        ->values();
                                @endphp
                                <x-select wire:model="newColumnAfterId"
                                          id="newColumnAfterId"
                                          :options="$columnOptions" />
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                        <button type="button" class="btn btn-outline btn-sm"
                                @click="hideModal(); $wire.$island('listModal').closeListModal()">
                            {{ __('app.board.cancel') }}
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i data-lucide="plus" class="size-4"></i> {{ __('app.board.create') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endisland

    {{-- List Edit Modal --}}
    <div x-data="modalScroll(['$wire.editingColumnId'])"
         x-show="$wire.editingColumnId"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ __('app.board.rename_list') }}">
        <div class="modal-backdrop"></div>

        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <form wire:submit="updateColumn">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                        <h5 class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                            <div class="icon-chip h-9 w-9">
                                <i data-lucide="pencil" class="size-4.5"></i>
                            </div>
                            {{ __('app.board.rename_list') }}
                        </h5>
                        <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}"
                                wire:click="closeEditListModal">
                            <i data-lucide="x" class="size-5"></i>
                        </button>
                    </div>

                    <div class="px-6 py-5">
                        <label for="editListName" class="label">{{ __('app.board.column_name_placeholder') }} <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="editingColumnName" id="editListName"
                               class="input @error('editingColumnName') input-error @enderror"
                               placeholder="{{ __('app.board.list_name_placeholder') }}"
                               autofocus required>
                        @error('editingColumnName') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror

                        <div class="mt-4">
                            <label for="editingColumnEmoji" class="label">{{ __('app.board.emoji') }}</label>
                            @php
                                $presetEmojis = $this->emojiOptions;
                            @endphp
                            <x-select iconOnly wire:model="editingColumnEmoji"
                                      :placeholder="__('app.board.no_emoji')"
                                      none
                                      :none-label="__('app.board.no_emoji')"
                                      :options="$presetEmojis" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                        <button type="button" class="btn btn-outline btn-sm" wire:click="closeEditListModal">
                            {{ __('app.board.cancel') }}
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i data-lucide="check" class="size-4"></i> {{ __('app.board.save') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    {{-- Column Automation Modal (board admin only) --}}
    @if ($board->isAdmin(auth()->user()))
        <div x-data="modalScroll(['$wire.automationColumnId'])"
             @keydown.escape.window="$wire.closeColumnAutomationModal()"
             x-show="$wire.automationColumnId"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[65] flex items-center justify-center p-4" role="dialog" aria-modal="true"
             aria-label="{{ __('app.automation.title') }}">
            <div class="modal-backdrop"></div>

            <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-kanban-float"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-10"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 translate-y-10">
                <form wire:submit="addColumnAutomation">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                        <h5 class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                            <div class="icon-chip h-9 w-9">
                                <i data-lucide="zap" class="size-4.5"></i>
                            </div>
                            {{ __('app.automation.title') }}
                        </h5>
                        <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}"
                                wire:click="closeColumnAutomationModal">
                            <i data-lucide="x" class="size-5"></i>
                        </button>
                    </div>

                    <div class="modal-scroll max-h-[70vh] overflow-y-auto px-6 py-5">
                        @php
                            $automationColumn = $this->board->columns->firstWhere('id', $this->automationColumnId);
                            $columnLabel = $automationColumn
                                ? ($automationColumn->emoji ? $automationColumn->emoji . ' ' : '') . $automationColumn->name
                                : null;
                        @endphp

                        <div class="mb-4 flex items-start gap-3 rounded-xl bg-[#3badbc]/[0.07] px-4 py-3">
                            <i data-lucide="zap" class="mt-0.5 size-4 shrink-0 text-[#3badbc]"></i>
                            <p class="text-sm text-slate-600">
                                {{ __('app.automation.rules_hint') }}
                            </p>
                        </div>

                        <div class="mb-2 flex items-center justify-between gap-2">
                            <span class="text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                {{ __('app.automation.rules') }}
                            </span>
                            @if ($automationColumn)
                                <span class="truncate text-xs font-medium text-slate-500">
                                    {{ __('app.automation.when_enter', ['list' => $columnLabel]) }}
                                </span>
                            @endif
                        </div>

                        @if ($automationColumn?->automations->isEmpty())
                            <div class="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center">
                                <p class="text-sm text-slate-400">{{ __('app.automation.no_rules') }}</p>
                            </div>
                        @else
                            <ul class="mb-4 space-y-2">
                                @foreach ($automationColumn?->automations ?? [] as $automation)
                                    <li class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 shadow-sm">
                                        @php
                                            $ruleIcon = match (true) {
                                                $automation->action->value === 'mark_done' => 'check-check',
                                                $automation->action->needsOffset() => 'calendar-clock',
                                                $automation->action->value === 'mark_not_done' => 'undo-2',
                                                $automation->action->value === 'archive' => 'archive',
                                                $automation->action->value === 'add_tag' => 'tag',
                                                default => 'eraser',
                                            };
                                        @endphp
                                        <div class="icon-chip h-8 w-8 shrink-0">
                                            <i data-lucide="{{ $ruleIcon }}" class="size-4"></i>
                                        </div>
                                        <p class="min-w-0 flex-1 truncate text-sm text-slate-600">
                                            {{ $automation->preview() }}
                                        </p>
                                        <button type="button" x-data
                                                class="btn btn-ghost btn-sm px-1.5 text-red-500 hover:bg-red-50"
                                                aria-label="{{ __('app.automation.remove') }}"
                                                @click="$confirm('{{ js_quote(__('app.automation.confirm_remove_rule')) }}').then(ok => ok && $wire.removeColumnAutomation({{ $automation->id }}))">
                                            <i data-lucide="trash-2" class="size-4"></i>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="mb-1 mt-4 flex items-center gap-2 border-t border-slate-100 pt-4">
                            <i data-lucide="plus" class="size-4 shrink-0 text-slate-400"></i>
                            <span class="text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                {{ __('app.automation.add_rule') }}
                            </span>
                        </div>

                        @php
                            $offsetActions = collect(\App\Enums\AutomationAction::cases())
                                ->filter->needsOffset()->map->value->values()->all();
                            $tagActions = collect(\App\Enums\AutomationAction::cases())
                                ->filter->needsTag()->map->value->values()->all();
                        @endphp
                        <div x-data="{
                                offsetActions: @js($offsetActions),
                                tagActions: @js($tagActions),
                                showOffset: @js(in_array($this->automationAction, $offsetActions, true)),
                                showTag: @js(in_array($this->automationAction, $tagActions, true)),
                             }"
                             x-effect="showOffset = offsetActions.includes($wire.automationAction); showTag = tagActions.includes($wire.automationAction)">
                            <label for="automationAction" class="label">{{ __('app.automation.action') }}</label>
                            <x-select wire:model.live="automationAction"
                                      id="automationAction"
                                      placeholder="{{ __('app.automation.add_rule') }}"
                                      :options="$this->columnAutomationOptions" />
                            @error('automationAction') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror

                            <div x-show="showOffset" x-cloak class="mt-4">
                                <label for="automationOffset" class="label">{{ __('app.automation.offset') }}</label>
                                <input type="number" wire:model="automationOffset" id="automationOffset"
                                       min="0" max="365" step="1" class="input @error('automationOffset') input-error @enderror">
                                @error('automationOffset') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                <p class="mt-1 text-xs text-slate-400">{{ __('app.automation.offset_hint') }}</p>
                            </div>

                            <div x-show="showTag" x-cloak class="mt-4">
                                <label class="label">{{ __('app.automation.tag') }}</label>
                                <div class="flex flex-wrap gap-1.5 rounded-xl border border-slate-200 bg-white p-3">
                                    @forelse ($board->tags as $tag)
                                        <label class="tag-option" style="--tag-color: {{ $tag->color }};" title="{{ $tag->name }}">
                                            <input type="checkbox" class="sr-only" value="{{ $tag->id }}"
                                                   wire:model.live="automationTagIds">
                                            @if ($tag->emoji) <span class="tag-option-emoji">{{ $tag->emoji }}</span> @endif
                                            <span>{{ $tag->name }}</span>
                                        </label>
                                    @empty
                                        <p class="text-sm text-slate-400">{{ __('app.board.no_tags_hint') }}</p>
                                    @endforelse
                                </div>
                                @error('automationTagIds') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                @error('automationTagIds.*') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                        <button type="button" class="btn btn-outline btn-sm" wire:click="closeColumnAutomationModal">
                            {{ __('app.board.close') }}
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled">
                            <i data-lucide="plus" class="size-4"></i> {{ __('app.automation.add') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Version Modal (create or edit) --}}
    <div x-data="modalScroll(['$wire.editingVersionId', '$wire.versionColumnId'])"
         data-version-modal
         @version-modal-open.window="startOpening()"
         x-show="opening || $wire.editingVersionId !== null || $wire.versionColumnId !== null"
         x-cloak
         @keydown.escape.window="if ($wire.editingCardId || $wire.creatingColumnId || $wire.showCardLogModal) return; finishOpening(); $dispatch('version-modal-close'); $wire.closeVersionModal()"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ $editingVersionId !== null ? __('app.board.edit_version') : __('app.board.new_version') }}">
        <div class="modal-backdrop"></div>

        <div class="relative flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <div x-show="opening" x-cloak class="absolute inset-0 z-20 flex items-center justify-center bg-white">
                <i data-lucide="loader-circle" class="size-6 animate-spin text-slate-400"></i>
            </div>
            <div class="flex shrink-0 items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                <h5 class="flex min-w-0 flex-1 items-center gap-2.5 text-lg font-bold text-slate-900">
                    @if ($editingVersionId === null)
                        <span class="truncate">{{ __('app.board.new_version') }}</span>
                    @else
                        <input type="text" wire:model.live.blur="versionTitle" id="versionTitle"
                               class="input min-w-0 flex-1 rounded-lg border-transparent bg-transparent px-2.5 py-1 text-lg font-bold text-slate-900 shadow-none transition hover:bg-white/80 focus:border-kanban-primary focus:bg-white focus:shadow-sm @error('versionTitle') input-error @enderror"
                               aria-label="{{ __('app.board.title_label') }}" required
                               @disabled($editingVersionLocked)>
                    @endif
                </h5>
                @if ($editingVersionId !== null)
                    <div class="flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700"
                         x-data="{ saved: false, timer: null }"
                         x-on:version-autosaved.window="saved = true; clearTimeout(timer); timer = setTimeout(() => saved = false, 1600)"
                         x-show="saved"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="scale-75 opacity-0"
                         x-transition:enter-end="scale-100 opacity-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="scale-100 opacity-100"
                         x-transition:leave-end="scale-75 opacity-0"
                         x-cloak>
                        <i data-lucide="check" class="size-3.5"></i>
                        <span>{{ __('app.board.saved') }}</span>
                    </div>
                @endif
                <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}"
                        @click="finishOpening(); $dispatch('version-modal-close'); $wire.closeVersionModal()">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>

            <form x-data="versionTaskPicker({ tasks: @js($this->versionTaskOptions->map(fn($t) => ['id' => $t->id, 'title' => $t->title, 'column' => $t->column?->name, 'type' => $t->type?->name ?? __('app.board.no_type'), 'emoji' => $t->type?->emoji])->values()), linked: @js($versionLinkedTasks), selected: @js($versionTaskIds) })"
                  x-on:submit.prevent="$wire.call('saveVersion', selected.map(Number))"
                  class="flex min-h-0 flex-1 flex-col">
                <div class="modal-scroll flex min-h-0 flex-1 flex-col overflow-y-auto px-6 py-5 lg:overflow-hidden">
                    <div class="flex min-h-0 flex-col gap-6 lg:h-full lg:flex-row lg:gap-6">
                        <div class="modal-scroll min-w-0 flex-1 space-y-6 lg:min-h-0 lg:overflow-y-auto lg:px-2" {{ ($editingVersionLocked || (! ($canEditVersionFully ?? false) && ! ($canEditVersionLimited ?? false) && ! ($canEditVersionTasks ?? false))) ? 'inert' : '' }}>
                            <div class="grid gap-4">
                                @if ($editingVersionId === null)
                                    <div>
                                        <label for="versionColumnId" class="label">{{ __('app.board.column_label') }} <span class="text-red-500">*</span></label>
                                        <x-select wire:model="versionColumnId"
                                                  :live="false"
                                                  :placeholder="__('app.board.select_column')"
                                                  :options="$board->columns->sortBy('position')" />
                                        @error('versionColumnId') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="versionTitle" class="label">{{ __('app.board.title_label') }} <span class="text-red-500">*</span></label>
                                        <input type="text" wire:model="versionTitle" id="versionTitle"
                                               class="input @error('versionTitle') input-error @enderror"
                                               placeholder="{{ __('app.board.version_title_placeholder') }}" required>
                                        @error('versionTitle') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                @endif
                                <div x-data="{ editing: false, remaining: {{ 10000 - mb_strlen($versionDescription ?? '') }} }"
                                     @version-modal-open.window="editing = false"
                                     @version-modal-close.window="editing = false">
                                    @php $descLines = mb_substr_count($versionDescription ?? '', "\n") + 1; @endphp

                                    <label for="versionDescription" class="section-header">
                                        <i data-lucide="square-pen" class="size-3.5"></i>
                                        <span>{{ __('app.board.description_label') }}</span>
                                    </label>

                                    {{-- Preview e editor ocupam a mesma celula: trocar de estado
                                         nao muda a altura do bloco, entao o conteudo abaixo
                                         nao se desloca no meio de um clique. --}}
                                    <div class="grid">
                                        <button type="button"
                                                :class="editing ? 'invisible' : ''"
                                                @disabled($editingVersionId !== null && ! ($canEditVersionFully ?? false))
                                                @click="if ({{ $editingVersionId !== null && ! ($canEditVersionFully ?? false) ? 'true' : 'false' }}) return; editing = true; $nextTick(() => document.getElementById('versionDescription')?.focus())"
                                                class="col-start-1 row-start-1 flex min-h-[44px] w-full items-start rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-left text-sm shadow-sm transition hover:border-slate-400 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-70"
                                                aria-label="{{ __('app.board.description_label') }}">
                                            @if ($versionDescription)
                                                <div class="markdown-body min-w-0 flex-1 text-slate-700" x-data="markdownBlock(@js($versionDescription))" x-html="html"></div>
                                            @else
                                                <span class="text-slate-400">{{ __('app.board.description_placeholder') }}</span>
                                            @endif
                                        </button>

                                        <div :class="!editing ? 'invisible' : ''"
                                             x-cloak
                                             class="col-start-1 row-start-1">
                                            <x-mention :users="$boardMemberOptions">
                                                <textarea wire:model.live.blur="versionDescription" id="versionDescription"
                                                          @blur="editing = false"
                                                          class="input @error('versionDescription') input-error @enderror"
                                                          rows="{{ max($descLines, 4) }}" maxlength="10000"
                                                          @input="remaining = 10000 - [...$event.target.value].length"
                                                          style="resize: none;"
                                                          placeholder="{{ __('app.board.description_placeholder') }}"></textarea>
                                            </x-mention>
                                            <div class="mt-1 flex items-center gap-3">
                                                <x-markdown-help />
                                                <span class="text-xs font-medium text-slate-400" x-text="remaining.toLocaleString(@js(str_replace('_', '-', app()->getLocale()))) + ' {{ __('app.board.chars_left') }}'"></span>
                                            </div>
                                        </div>
                                    </div>
                                    @error('versionDescription') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <section class="anim-pop-in">
                                <div class="section-header">
                                    <i data-lucide="user-check" class="size-3.5"></i>
                                    <span>{{ __('app.board.version_assignee') }}</span>
                                </div>
                                @php $selectedVersionAssignees = $board->users->whereIn('id', $versionAssignees); @endphp
                                <div class="relative" x-data="floatMenu" @click.outside="close(false)">
                                    <div class="flex items-center -space-x-2">
                                        @foreach ($selectedVersionAssignees as $user)
                                            @if ($editingVersionId === null || ($canEditVersionFully ?? false))
                                            <button type="button"
                                                    class="avatar-pick avatar-pick-selected"
                                                    wire:click="removeVersionAssignee({{ $user->id }})"
                                                    wire:loading.attr="disabled"
                                                    title="{{ __('app.board.unassign') }} · {{ $user->name }}">
                                                <x-avatar :user="$user" size="h-8 w-8" variant="kanban" />
                                            </button>
                                            @else
                                            <span class="inline-flex"><x-avatar :user="$user" size="h-8 w-8" variant="kanban" /></span>
                                            @endif
                                        @endforeach
                                        @if (($editingVersionId === null || ($canEditVersionFully ?? false)) && $board->users->isNotEmpty())
                                            <button type="button"
                                                    x-ref="anchor"
                                                    class="avatar-pick avatar-pick-add shrink-0"
                                                    @pointerdown="toggle()"
                                                    @click="$event.detail === 0 && toggle()"
                                                    :class="{ 'avatar-pick-add-active': open }"
                                                    :aria-expanded="open.toString()"
                                                    aria-haspopup="menu"
                                                    aria-label="{{ __('app.board.assignment_manage') }}"
                                                    title="{{ __('app.board.assignment_manage') }}">
                                                <i data-lucide="plus" class="size-4"></i>
                                            </button>
                                        @endif
                                    </div>
                                    <div x-show="open" x-cloak
                                         x-ref="panel"
                                         wire:ignore.self
                                         x-transition.opacity.duration.100ms
                                         class="assign-popover">
                                        <p class="px-3 pb-1 pt-3 text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                            {{ __('app.board.version_assignee') }}
                                        </p>
                                        <div class="modal-scroll flex max-h-56 flex-wrap gap-1.5 overflow-y-auto px-3 pb-3">
                                            @foreach ($board->users as $user)
                                                <label class="avatar-pick" title="{{ $user->name }}">
                                                    <input type="checkbox" class="sr-only" value="{{ $user->id }}"
                                                           wire:model.live="versionAssignees" wire:loading.attr="disabled"
                                                           @change="close(false)">
                                                    <x-avatar :user="$user" size="h-8 w-8" variant="kanban" />
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                @error('versionAssignees') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                            </section>

                            <section class="anim-pop-in">
                                <div class="section-header">
                                    <i data-lucide="calendar-check" class="size-3.5"></i>
                                    <span>{{ __('app.board.version_date') }}</span>
                                </div>
                                <x-date-picker id="versionDate" model="versionDate" :value="$versionDate" :disabled="$editingVersionLocked || ($editingVersionId !== null && ! ($canEditVersionLimited ?? false))" />
                                @error('versionDate') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                            </section>

                            @php
                                $versionChecklistTotal = count($versionChecklist);
                                $versionChecklistDone = collect($versionChecklist)->where('is_done', true)->count();
                                $versionChecklistPercent = $versionChecklistTotal > 0 ? round($versionChecklistDone / $versionChecklistTotal * 100) : 0;
                            @endphp
                            <section class="anim-pop-in">
                                <div class="section-header">
                                    <i data-lucide="list-checks" class="size-3.5"></i>
                                    <span>{{ __('app.board.checklist') }}</span>
                                    @if ($versionChecklistTotal > 0)
                                        <span class="ml-auto text-xs font-medium text-slate-400">{{ $versionChecklistDone }}/{{ $versionChecklistTotal }} · {{ $versionChecklistPercent }}%</span>
                                    @endif
                                </div>

                                @if ($versionChecklistTotal > 0)
                                    <div class="mb-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full bg-kanban-primary transition-all duration-500 ease-out"
                                             style="width: {{ $versionChecklistPercent }}%"></div>
                                    </div>
                                    <ul class="mb-3 space-y-1">
                                        @foreach ($versionChecklist as $item)
                                            <li wire:key="version-checklist-{{ $item['id'] }}"
                                                class="group flex items-start gap-2 rounded-lg px-1.5 py-1 transition hover:bg-slate-100">
                                                @if ($editingVersionChecklistItemId === (string) $item['id'])
                                                    <div class="flex min-w-0 flex-1 items-stretch gap-2">
                                                        <input type="text" wire:model="editingVersionChecklistItemBody"
                                                               wire:keydown.enter.prevent="updateVersionChecklistItem"
                                                               class="input flex-1 @error('editingVersionChecklistItemBody') input-error @enderror"
                                                               placeholder="{{ __('app.board.checklist_placeholder') }}" maxlength="255">
                                                        <button type="button" wire:click="updateVersionChecklistItem"
                                                                class="inline-flex shrink-0 items-center justify-center rounded-lg bg-kanban-primary px-2.5 text-xs font-semibold text-white transition hover:opacity-90"
                                                                aria-label="{{ __('app.board.checklist_save') }}">
                                                            <i data-lucide="check" class="size-3.5"></i>
                                                        </button>
                                                        <button type="button" wire:click="cancelEditVersionChecklistItem"
                                                                class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-500 transition hover:bg-slate-100"
                                                                aria-label="{{ __('app.board.cancel') }}">
                                                            <i data-lucide="x" class="size-3.5"></i>
                                                        </button>
                                                    </div>
                                                    @error('editingVersionChecklistItemBody') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                                @else
                                                    <button type="button"
                                                            wire:click="toggleVersionChecklistItem('{{ $item['id'] }}')"
                                                            @disabled(! ($canToggleVersionChecklist ?? false))
                                                            class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded border transition-all duration-150 {{ ($canToggleVersionChecklist ?? false) ? 'hover:scale-110' : 'cursor-default opacity-70' }} {{ $item['is_done'] ? 'border-kanban-primary bg-kanban-primary text-white' : 'border-slate-300 bg-white' }}"
                                                            aria-pressed="{{ $item['is_done'] ? 'true' : 'false' }}">
                                                        @if ($item['is_done'])
                                                            <i data-lucide="check" class="size-3"></i>
                                                        @endif
                                                    </button>
                                                    <span class="flex-1 text-sm leading-snug {{ $item['is_done'] ? 'text-slate-400 line-through' : 'text-slate-700' }}">{{ $item['title'] }}</span>
                                                    @if ($canManageVersionChecklist ?? false)
                                                        <span class="flex shrink-0 items-center gap-0.5 text-slate-300 opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100">
                                                            <button type="button" wire:click="moveVersionChecklistItem('{{ $item['id'] }}', -1)"
                                                                    class="rounded-md p-0.5 transition hover:bg-slate-200 hover:text-slate-600"
                                                                    @disabled($loop->first)
                                                                    aria-label="{{ __('app.board.checklist_move_up') }}">
                                                                <i data-lucide="chevron-up" class="size-3.5"></i>
                                                            </button>
                                                            <button type="button" wire:click="moveVersionChecklistItem('{{ $item['id'] }}', 1)"
                                                                    class="rounded-md p-0.5 transition hover:bg-slate-200 hover:text-slate-600"
                                                                    @disabled($loop->last)
                                                                    aria-label="{{ __('app.board.checklist_move_down') }}">
                                                                <i data-lucide="chevron-down" class="size-3.5"></i>
                                                            </button>
                                                            <button type="button" wire:click="startEditVersionChecklistItem('{{ $item['id'] }}')"
                                                                    class="rounded-md p-0.5 transition hover:bg-slate-200 hover:text-slate-600"
                                                                    aria-label="{{ __('app.board.checklist_edit') }}">
                                                                <i data-lucide="pencil" class="size-3.5"></i>
                                                            </button>
                                                            <button type="button" wire:click="removeVersionChecklistItem('{{ $item['id'] }}')"
                                                                    class="rounded-md p-0.5 transition hover:bg-red-50 hover:text-red-500"
                                                                    aria-label="{{ __('app.board.checklist_delete') }}">
                                                                <i data-lucide="x" class="size-3.5"></i>
                                                            </button>
                                                        </span>
                                                    @endif
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <div class="mb-3 flex items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-100/60 px-3 py-3.5 text-sm text-slate-400">
                                        <i data-lucide="list-checks" class="size-4"></i>
                                        <span>{{ __('app.board.checklist_empty') }}</span>
                                    </div>
                                @endif

                                @if (! $editingVersionLocked && ($canManageVersionChecklist ?? false))
                                    <div class="flex gap-2">
                                        <input type="text" wire:model="newChecklistItem"
                                               wire:keydown.enter.prevent="addVersionChecklistItem"
                                               class="input flex-1 @error('newChecklistItem') input-error @enderror"
                                               placeholder="{{ __('app.board.checklist_placeholder') }}" maxlength="255">
                                        <button type="button" class="btn btn-outline btn-sm shrink-0 px-2.5"
                                                wire:click="addVersionChecklistItem"
                                                aria-label="{{ __('app.board.checklist_add') }}">
                                            <i data-lucide="plus" class="size-4"></i>
                                        </button>
                                    </div>
                                    @error('newChecklistItem') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                @endif
                            </section>


                        </div>

                    {{-- As duas visoes ficam na mesma celula do grid: a altura da
                         coluna e a da maior delas, entao trocar de visao nao mexe
                         no tamanho do modal. No celular so a visivel ocupa espaco. --}}
                    <div class="modal-scroll w-full lg:grid lg:w-[380px] lg:min-h-0 lg:flex-shrink-0 lg:overflow-y-auto lg:px-2">
                        <section class="anim-pop-in lg:col-start-1 lg:row-start-1"
                                 :class="managing ? 'invisible max-lg:hidden' : ''">
                            <div class="section-header relative max-sm:flex-wrap max-sm:gap-y-1">
                                <i data-lucide="list-checks" class="size-3.5"></i>
                                <span>{{ __('app.board.version_tasks_selected') }}</span>
                                @if (! $editingVersionLocked && ($canEditVersionTasks ?? false))
                                    <button type="button" x-on:click="openManaging()"
                                            class="ml-auto rounded-md px-2 py-1 text-xs font-medium leading-none text-slate-400 hover:bg-slate-200 hover:text-slate-600 sm:absolute sm:right-0 sm:top-1/2 sm:ml-0 sm:-translate-y-1/2">
                                        {{ __('app.board.version_manage_tasks') }} · <span x-text="selected.length"></span>
                                    </button>
                                @endif
                            </div>

                            <template x-if="selected.length === 0">
                                <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-100/60 px-3 py-7 text-center">
                                    <div class="icon-chip h-10 w-10 text-slate-400">
                                        <i data-lucide="package" class="size-5"></i>
                                    </div>
                                    <p class="text-sm font-medium text-slate-500">{{ __('app.board.version_selected_empty') }}</p>
                                </div>
                            </template>
                            <div x-show="selected.length > 0" x-cloak class="space-y-3">
                                <template x-for="group in groups" :key="group.type">
                                    <div class="rounded-xl border border-slate-200 bg-slate-100/60 p-2.5">
                                        <p class="mb-2 flex items-center gap-1.5 px-1 text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                            <template x-if="group.emoji">
                                                <span class="text-xs leading-none" x-text="group.emoji"></span>
                                            </template>
                                            <span x-text="group.type"></span>
                                        </p>
                                        <div class="space-y-1">
                                            <template x-for="task in group.tasks" :key="task.id">
                                                <button type="button"
                                                        @click="$wire.$island('cardModal').openEditCard(task.id); $dispatch('card-modal-open')"
                                                        class="group flex w-full items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-left transition hover:border-kanban-primary hover:bg-kanban-primary/5">
                                                    <span class="min-w-0 flex-1 break-words text-sm font-medium text-slate-800" x-text="task.title"></span>
                                                    <span x-show="task.archived" class="shrink-0 rounded-md bg-slate-200 px-1.5 py-0.5 text-[0.65rem] font-semibold text-slate-500">
                                                        {{ __('app.board.version_task_archived') }}
                                                    </span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </section>

                        <section class="anim-pop-in lg:col-start-1 lg:row-start-1 lg:flex lg:min-h-0 lg:flex-col"
                                 :class="!managing ? 'invisible max-lg:hidden' : ''">
                            <div class="section-header relative max-sm:flex-wrap max-sm:gap-y-1">
                                <i data-lucide="package" class="size-3.5"></i>
                                <span>{{ __('app.board.version_tasks') }}</span>
                                <button type="button" x-on:click="closeManaging()"
                                        class="ml-auto rounded-md px-2 py-1 text-xs font-medium leading-none text-slate-400 hover:bg-slate-200 hover:text-slate-600 sm:absolute sm:right-0 sm:top-1/2 sm:ml-0 sm:-translate-y-1/2">
                                    {{ __('app.board.version_back') }}
                                </button>
                            </div>

                            <div class="mb-2 flex items-center justify-end gap-1.5">
                                <button type="button"
                                        x-on:click="clear()"
                                        class="rounded-md px-2 py-1 text-xs font-medium leading-none text-slate-400 hover:bg-slate-200 hover:text-slate-600">
                                    {{ __('app.board.version_clear_tasks') }}
                                </button>
                                <button type="button"
                                        x-on:click="selectAll()"
                                        class="rounded-md px-2 py-1 text-xs font-medium leading-none text-slate-400 hover:bg-slate-200 hover:text-slate-600">
                                    {{ __('app.board.version_select_all') }}
                                </button>
                            </div>

                            <div x-show="tasks.length === 0" class="flex min-h-72 flex-1 flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-100/60 px-3 py-7 text-center">
                                <div class="icon-chip h-10 w-10 text-slate-400">
                                    <i data-lucide="package-search" class="size-5"></i>
                                </div>
                                <p class="text-sm font-medium text-slate-500">{{ __('app.board.version_no_tasks') }}</p>
                            </div>
                            {{-- Lista estatica: cada linha fica no DOM. Marcar so troca a
                                 classe, nada reconstroi a lista. --}}
                            <div x-show="tasks.length > 0" x-ref="list"
                                 class="min-h-72 flex-1 space-y-3 overflow-y-auto overscroll-contain pr-1">
                                @foreach ($this->versionTaskOptions->groupBy(fn ($task) => $task->type?->name ?? __('app.board.no_type'))->sortKeys() as $tipo => $tarefas)
                                    <div class="rounded-xl border border-slate-200 bg-slate-100/60 p-2.5">
                                        <p class="mb-2 flex items-center gap-1.5 px-1 text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                            @if ($tarefas->first()->type?->emoji)
                                                <span class="text-xs leading-none">{{ $tarefas->first()->type->emoji }}</span>
                                            @endif
                                            <span>{{ $tipo }}</span>
                                        </p>
                                        <div class="space-y-1">
                                            @foreach ($tarefas as $task)
                                                <button type="button"
                                                        data-version-task="{{ $task->id }}"
                                                        x-on:click="toggle('{{ $task->id }}')"
                                                        :class="isSelected('{{ $task->id }}') ? 'border-kanban-primary bg-kanban-primary/5' : 'border-slate-200 bg-white'"
                                                        class="flex w-full items-center gap-2.5 rounded-lg border px-2.5 py-2 text-left transition hover:bg-slate-50">
                                                    <span class="min-w-0 flex-1 break-words text-sm font-medium text-slate-800">{{ $task->title }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Um so botao aplica o que estiver marcado na lista. --}}
                            <div class="mt-2 flex items-center gap-2">
                                <button type="button" x-on:click="confirm()"
                                        class="btn btn-primary btn-sm flex-1">
                                    <i data-lucide="check" class="size-4"></i>
                                    <span>{{ __('app.board.version_confirm_tasks') }}</span>
                                </button>
                            </div>
                        </section>
                    </div>
                </div>
                </div>

                @if ($editingVersionId !== null)
                    @if ($editingVersionLocked)
                        <div class="flex shrink-0 items-center justify-end gap-2 border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                            <button type="button" class="btn btn-primary btn-sm" wire:click="unarchiveVersion({{ $editingVersionId }})">
                                <i data-lucide="archive-restore" class="size-4"></i> {{ __('app.board.unarchive') }}
                            </button>
                            <button type="button" class="btn btn-outline btn-sm" wire:click="closeVersionModal">
                                <i data-lucide="x" class="size-4"></i> {{ __('app.board.close') }}
                            </button>
                        </div>
                    @else
                    <div x-show="$wire.showMovePanel" x-cloak
                         x-transition.opacity.duration.150ms
                         class="shrink-0 border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('app.board.move_copy_card') }}</p>
                        <div class="flex flex-wrap items-end gap-2">
                            <div class="min-w-[180px] flex-1">
                                <span class="label">{{ __('app.board.target_list') }}</span>
                                <x-select wire:model="moveTargetColumnId"
                                          :placeholder="__('app.board.select_column')"
                                          none
                                          :none-label="__('app.board.select_column')"
                                          :options="$board->columns->sortBy('position')" />
                            </div>
                            <div class="flex shrink-0 gap-2 pb-0.5">
                                <button type="button" class="btn btn-sm btn-danger"
                                        @click="$wire.moveVersion({{ $editingVersionId }})"
                                        :disabled="! $wire.moveTargetColumnId">
                                    <i data-lucide="corner-up-right" class="size-4"></i> {{ __('app.board.move') }}
                                </button>
                                <button type="button" class="btn btn-sm btn-outline"
                                        @click="$wire.copyVersion({{ $editingVersionId }})"
                                        :disabled="! $wire.moveTargetColumnId">
                                    <i data-lucide="copy" class="size-4"></i> {{ __('app.board.copy') }}
                                </button>
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-slate-400">{{ __('app.board.version_move_hint') }}</p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2 border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                        <x-actions-menu>
                        @if ($canDeleteVersion ?? false)
                        <button type="button" class="btn btn-sm btn-danger-ghost px-2"
                                x-data
                                @click="$confirm('{{ __('app.board.confirm_delete_version') }}').then(ok => ok && $wire.deleteCard({{ $editingVersionId }}))">
                            <i data-lucide="trash-2" class="size-4"></i> {{ __('app.board.delete') }}
                        </button>
                        @endif
                        @if (($canMoveVersion ?? false) || ($canDeleteVersion ?? false))
                        <button type="button" class="btn btn-sm btn-ghost px-2" wire:click="toggleMovePanel">
                            <i data-lucide="corner-up-right" class="size-4"></i> {{ __('app.board.move_copy_card') }}
                        </button>
                        @endif
                        @if ($canArchiveVersion ?? false)
                        <button type="button" class="btn btn-sm btn-ghost px-2"
                                x-data
                                @click="$confirm('{{ __('app.board.confirm_archive_version') }}').then(ok => ok && $wire.archiveCard({{ $editingVersionId }}))">
                            <i data-lucide="archive" class="size-4"></i> {{ __('app.board.archive') }}
                        </button>
                        @endif
                        @if ($canViewVersionHistory ?? false)
                        <button type="button" class="btn btn-sm btn-ghost px-2" @click="$dispatch('card-log-open'); $wire.$island('logModal').openCardLog({{ $editingVersionId }})">
                            <i data-lucide="history" class="size-4"></i> {{ __('app.log.button') }}
                        </button>
                        @endif
                        </x-actions-menu>
                    </div>
                    @endif
                @else
                    <div class="flex shrink-0 justify-end border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                        <button type="submit" class="btn btn-primary btn-sm min-w-[120px]" wire:loading.attr="disabled" wire:target="saveVersion">
                            <i data-lucide="plus" class="size-4" wire:loading.remove wire:target="saveVersion"></i>
                            <i data-lucide="loader-circle" class="size-4 animate-spin" wire:loading wire:target="saveVersion"></i>
                            <span wire:loading.remove wire:target="saveVersion">{{ __('app.board.create') }}</span>
                            <span wire:loading wire:target="saveVersion">{{ __('app.board.creating') }}</span>
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>

    {{-- Card Modal (create or edit) --}}
    <div x-data="modalScroll(['$wire.editingCardId', '$wire.creatingColumnId'])"
         data-card-modal
         @card-modal-open.window="showModal()"
         x-show="opening || !!($wire.editingCardId || $wire.creatingColumnId)"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 {{ $editingVersionId !== null || $versionColumnId !== null ? 'z-[70]' : 'z-[60]' }} flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ $creatingColumnId !== null ? __('app.board.new_card') : __('app.board.edit_card') }}">
        <div class="modal-backdrop"></div>

        <div class="relative flex max-h-[90vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <div x-show="opening" x-cloak class="absolute inset-0 z-20 flex items-center justify-center bg-white">
                <i data-lucide="loader-circle" class="size-6 animate-spin text-slate-400"></i>
            </div>
            @island(name: 'cardModal', always: true)
            <form @submit.prevent="$wire.creatingColumnId !== null && $wire.createCard()" class="flex min-h-0 flex-1 flex-col">
                    <div class="flex shrink-0 items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                        <h5 class="flex min-w-0 flex-1 items-center gap-2.5 text-lg font-bold text-slate-900">
                            @if ($creatingColumnId !== null)
                                <span class="truncate">{{ __('app.board.new_card') }}</span>
                            @elseif ($editingCardLocked || ! ($canEditAll ?? false))
                                <span class="min-w-0 flex-1 truncate rounded-lg px-2.5 py-1 text-lg font-bold text-slate-900" aria-label="{{ __('app.board.title_label') }}">{{ $cardTitle }}</span>
                            @else
                                <input type="text" wire:model.live.blur="cardTitle" id="cardTitle"
                                       class="input min-w-0 flex-1 rounded-lg border-transparent bg-transparent px-2.5 py-1 text-lg font-bold text-slate-900 shadow-none transition hover:bg-white/80 focus:border-kanban-primary focus:bg-white focus:shadow-sm @error('cardTitle') input-error @enderror"
                                       aria-label="{{ __('app.board.title_label') }}" required>
                                @error('cardTitle') <p class="text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                            @endif
                            @if (!$creatingColumnId && $editingCardArchived)
                                <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-700">{{ __('app.board.archived') }}</span>
                            @endif
                            @if (!$creatingColumnId && $editingCardDone)
                                <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">{{ __('app.board.completed') }}</span>
                            @endif
                            <div class="flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700"
                                 x-data="{ saved: false, timer: null }"
                                 x-on:card-autosaved.window="saved = true; clearTimeout(timer); timer = setTimeout(() => saved = false, 1600)"
                                 x-show="saved"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="scale-75 opacity-0"
                                 x-transition:enter-end="scale-100 opacity-100"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="scale-100 opacity-100"
                                 x-transition:leave-end="scale-75 opacity-0"
                                 x-cloak>
                                <i data-lucide="check" class="size-3.5"></i>
                                <span>{{ __('app.board.saved') }}</span>
                            </div>
                        </h5>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button"
                                    class="btn btn-ghost btn-sm px-2"
                                    aria-label="{{ $creatingColumnId !== null ? __('app.board.cancel') : __('app.board.close') }}"
                                    title="{{ $creatingColumnId !== null ? __('app.board.cancel') : __('app.board.close') }}"
                                    @click="finishOpening(); $wire.$island('cardModal').closeCardModal()">
                                <i data-lucide="x" class="size-5"></i>
                            </button>
                        </div>
                    </div>

                    <div class="modal-scroll flex min-h-0 flex-1 flex-col gap-6 overflow-y-auto px-6 py-5 md:flex-row md:gap-5 md:overflow-hidden">
                        <div class="modal-scroll md:min-h-0 md:flex-1 md:overflow-y-auto md:px-2">
                            <div class="space-y-7">
                            <section class="anim-pop-in" {{ ($editingCardLocked || ($creatingColumnId === null && ! ($canEditAll ?? false))) ? 'inert' : '' }}>
                                @if ($creatingColumnId === null)
                                    <div class="section-header">
                                        <i data-lucide="square-pen" class="size-3.5"></i>
                                        <span>{{ __('app.board.details') }}</span>
                                    </div>
                                @endif
                                @if ($creatingColumnId !== null)
                                    <div class="grid gap-4 sm:grid-cols-1">
                                        <div>
                                            <label for="creatingColumnId" class="label flex items-center gap-1.5"><i data-lucide="columns-3" class="size-3.5"></i> {{ __('app.board.column_label') }} <span class="text-red-500">*</span></label>
                                            <x-select wire:model="creatingColumnId"
                                                      :live="false"
                                                      :placeholder="__('app.board.select_column')"
                                                      :options="$board->columns->sortBy('position')" />
                                            @error('creatingColumnId') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label for="cardTitle" class="label flex items-center gap-1.5"><i data-lucide="pencil" class="size-3.5"></i> {{ __('app.board.title_label') }} <span class="text-red-500">*</span></label>
<input type="text" wire:model.live.blur="cardTitle" id="cardTitle" @keydown.enter.prevent
                                                   class="input @error('cardTitle') input-error @enderror"
                                                   required autofocus>
                                            @error('cardTitle') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                @endif
                                <div class="mt-4" x-data="{ editing: false, remaining: {{ 10000 - mb_strlen($cardDescription ?? '') }} }"
                                     @card-modal-open.window="editing = false"
                                     @card-modal-closed.window="editing = false">
                                    @php $descLines = mb_substr_count($cardDescription ?? '', "\n") + 1; @endphp

                                    @if ($creatingColumnId !== null)
                                        <label for="cardDescription" class="label flex items-center gap-1.5"><i data-lucide="square-pen" class="size-3.5"></i> {{ __('app.board.description_label') }}</label>
                                    @endif

                                    {{-- Preview e editor ocupam a mesma celula: trocar de estado
                                         nao muda a altura do bloco, entao o conteudo abaixo
                                         nao se desloca no meio de um clique. --}}
                                    <div class="grid">
                                        <button type="button"
                                                :class="editing ? 'invisible' : ''"
                                                @disabled($editingCardLocked)
                                                @click="editing = true; $nextTick(() => document.getElementById('cardDescription')?.focus())"
                                                class="col-start-1 row-start-1 flex min-h-[44px] w-full items-start rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-left text-sm shadow-sm transition hover:border-slate-400 hover:bg-slate-100"
                                                aria-label="{{ __('app.board.description_label') }}">
                                            @if ($cardDescription)
                                                <div class="markdown-body min-w-0 flex-1 text-slate-700" x-data="markdownBlock(@js($cardDescription))" x-html="html"></div>
                                            @else
                                                <span class="text-slate-400">{{ __('app.board.description_placeholder') }}</span>
                                            @endif
                                        </button>

                                        <div :class="!editing ? 'invisible' : ''"
                                             x-cloak
                                             class="col-start-1 row-start-1">
                                            <x-mention :users="$boardMemberOptions">
                                                <textarea wire:model.live.blur="cardDescription" id="cardDescription"
                                                          @disabled($editingCardLocked)
                                                          @blur="editing = false"
                                                          class="input @error('cardDescription') input-error @enderror"
                                                          rows="{{ max($descLines, 4) }}" maxlength="10000"
                                                          @input="remaining = 10000 - [...$event.target.value].length"
                                                          style="resize: none;"
                                                          placeholder="{{ __('app.board.description_placeholder') }}"></textarea>
                                            </x-mention>
                                            <div class="mt-1 flex items-center gap-3">
                                                <x-markdown-help />
                                                <span class="text-xs font-medium text-slate-400" x-text="remaining.toLocaleString(@js(str_replace('_', '-', app()->getLocale()))) + ' {{ __('app.board.chars_left') }}'"></span>
                                            </div>
                                            @error('cardDescription') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section class="anim-pop-in" {{ ($editingCardLocked || ! ($canEditAll ?? false)) ? 'inert' : '' }}>
                                <div class="grid gap-6 md:grid-cols-2">
                                    <div>
                                        <div class="section-header">
                                            <i data-lucide="code-2" class="size-3.5"></i>
                                            <span>{{ __('app.board.developers') }}</span>
                                        </div>
                                        @php $selectedAssignees = $board->users->whereIn('id', $cardAssignees); @endphp
                                        <div class="relative" x-data="floatMenu" @click.outside="close(false)">
                                            <div class="flex items-center -space-x-2">
                                                @foreach ($selectedAssignees as $user)
                                                    <button type="button"
                                                            class="avatar-pick avatar-pick-selected"
                                                            wire:click="removeAssignee({{ $user->id }})"
                                                            wire:loading.attr="disabled"
                                                            title="{{ __('app.board.unassign') }} · {{ $user->name }}">
                                                        <x-avatar :user="$user" size="h-8 w-8" variant="kanban" />
                                                    </button>
                                                @endforeach

                                                @if (! $editingCardLocked && ($canEditAll ?? false))
                                                <button type="button"
                                                        x-ref="anchor"
                                                        class="avatar-pick avatar-pick-add shrink-0"
                                                        @pointerdown="toggle()"
                                                        @click="$event.detail === 0 && toggle()"
                                                        :class="{ 'avatar-pick-add-active': open }"
                                                        :aria-expanded="open.toString()"
                                                        aria-haspopup="menu"
                                                        aria-label="{{ __('app.board.assignment_manage') }}"
                                                        title="{{ __('app.board.assignment_manage') }}">
                                                    <i data-lucide="plus" class="size-4"></i>
                                                </button>
                                                @elseif ($selectedAssignees->isEmpty())
                                                <span class="avatar-pick avatar-pick-add shrink-0 cursor-default opacity-60" aria-hidden="true">
                                                    <i data-lucide="code-2" class="size-4"></i>
                                                </span>
                                                @endif
                                            </div>

                                            <div x-show="open" x-cloak
                                                 x-ref="panel"
                                                 wire:ignore.self
                                                 x-transition.opacity.duration.100ms
                                                 class="assign-popover">
                                                <p class="px-3 pb-1 pt-3 text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                                    {{ __('app.board.developers') }}
                                                </p>
                                                <div class="modal-scroll flex max-h-56 flex-wrap gap-1.5 overflow-y-auto px-3 pb-3">
                                                    @forelse ($board->users as $user)
                                                        <label class="avatar-pick avatar-pick-people"
                                                               title="{{ $user->name }}">
                                                            <input type="checkbox" class="sr-only" value="{{ $user->id }}"
                                                                   wire:model.live="cardAssignees" wire:loading.attr="disabled"
                                                                   @change="close(false)">
                                                            <x-avatar :user="$user" size="h-8 w-8" variant="kanban" />
                                                        </label>
                                                    @empty
                                                    @endforelse
                                                </div>
                                            </div>
                                        </div>
                                        @error('cardAssignees') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <div class="section-header">
                                            <i data-lucide="flask-conical" class="size-3.5 text-slate-500"></i>
                                            <span>{{ __('app.board.testers') }}</span>
                                        </div>
                                        @php $selectedTesters = $board->users->whereIn('id', $cardTesters); @endphp
                                        <div class="relative" x-data="floatMenu" @click.outside="close(false)">
                                            <div class="flex items-center -space-x-2">
                                                @foreach ($selectedTesters as $user)
                                                    <button type="button"
                                                            class="avatar-pick avatar-pick-selected avatar-pick-neutral"
                                                            wire:click="removeTester({{ $user->id }})"
                                                            wire:loading.attr="disabled"
                                                            title="{{ __('app.board.unassign') }} · {{ $user->name }}">
                                                        <x-avatar :user="$user" size="h-8 w-8" variant="gray" />
                                                    </button>
                                                @endforeach

                                                @if (! $editingCardLocked && ($canEditAll ?? false))
                                                <button type="button"
                                                        x-ref="anchor"
                                                        class="avatar-pick avatar-pick-add shrink-0"
                                                        @pointerdown="toggle()"
                                                        @click="$event.detail === 0 && toggle()"
                                                        :class="{ 'avatar-pick-add-active': open }"
                                                        :aria-expanded="open.toString()"
                                                        aria-haspopup="menu"
                                                        aria-label="{{ __('app.board.assignment_manage') }}"
                                                        title="{{ __('app.board.assignment_manage') }}">
                                                    <i data-lucide="plus" class="size-4"></i>
                                                </button>
                                                @elseif ($selectedTesters->isEmpty())
                                                <span class="avatar-pick avatar-pick-add shrink-0 cursor-default opacity-60" aria-hidden="true">
                                                    <i data-lucide="flask-conical" class="size-4"></i>
                                                </span>
                                                @endif
                                            </div>

                                            <div x-show="open" x-cloak
                                                 x-ref="panel"
                                                 wire:ignore.self
                                                 x-transition.opacity.duration.100ms
                                                 class="assign-popover">
                                                <p class="px-3 pb-1 pt-3 text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                                    {{ __('app.board.testers') }}
                                                </p>
                                                <div class="modal-scroll flex max-h-56 flex-wrap gap-1.5 overflow-y-auto px-3 pb-3">
                                                    @forelse ($board->users as $user)
                                                        <label class="avatar-pick avatar-pick-neutral avatar-pick-people"
                                                               title="{{ $user->name }}">
                                                            <input type="checkbox" class="sr-only" value="{{ $user->id }}"
                                                                   wire:model.live="cardTesters" wire:loading.attr="disabled"
                                                                   @change="close(false)">
                                                            <x-avatar :user="$user" size="h-8 w-8" variant="gray" />
                                                        </label>
                                                    @empty
                                                    @endforelse
                                                </div>
                                            </div>
                                        </div>
                                        @error('cardTesters') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </section>

                            <section class="anim-pop-in" {{ ($editingCardLocked || ! $canEditLimited) ? 'inert' : '' }}>
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <label for="cardStartDate" class="label flex items-center gap-1.5"><i data-lucide="calendar-clock" class="size-3.5"></i> {{ __('app.board.start_date') }}</label>
                                        <x-date-picker id="cardStartDate" model="cardStartDate" :value="$cardStartDate" :disabled="$editingCardLocked || ! $canEditLimited" />
                                        @error('cardStartDate') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="cardDueDate" class="label flex items-center gap-1.5"><i data-lucide="calendar-check" class="size-3.5"></i> {{ __('app.board.due_date') }}</label>
                                        <x-date-picker id="cardDueDate" model="cardDueDate" :value="$cardDueDate" :overdue="! $editingCardDone" :disabled="$editingCardLocked || ! $canEditLimited" />
                                        @error('cardDueDate') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </section>

                            <section class="anim-pop-in">
                                <div class="section-header">
                                    <i data-lucide="git-branch" class="size-3.5"></i>
                                    <span>{{ __('app.board.branch') }}</span>
                                </div>
                                <div x-data="{ copied: false }">
                                    <div class="relative">
                                        <input type="text" wire:model.live.blur="cardBranch" id="cardBranch" @keydown.enter.prevent
                                               @disabled($editingCardLocked || ! $canEditLimited)
                                               class="input {{ empty($cardBranch) ? 'py-2.5' : 'py-2.5 pr-10' }} @error('cardBranch') input-error @enderror"
                                               placeholder="{{ __('app.board.branch_placeholder') }}">
                                        @if (!empty($cardBranch))
                                        <button type="button"
                                                class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                                                aria-label="{{ __('app.board.copy') }}"
                                                title="{{ __('app.board.copy_branch_title') }}"
                                                onclick="(function(){var t=document.getElementById('cardBranch')&&document.getElementById('cardBranch').value||''; if(!t){return;} try{ var doCopy=function(){ if(typeof navigator!=='undefined' && navigator.clipboard && typeof navigator.clipboard.writeText==='function'){ return navigator.clipboard.writeText(t); } var ta=document.createElement('textarea'); ta.value=t; ta.style.position='fixed'; ta.style.left='-9999px'; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); return Promise.resolve(); }; if(doCopy._done){return;} doCopy._done=true; doCopy().then(function(){ try{ window.dispatchEvent(new CustomEvent('toast',{detail:{type:'success',message:'{{ addslashes(__('app.board.copied')) }}'}})); }catch(e){} setTimeout(function(){try{delete doCopy._done;}catch(e){}},1500); }); }catch(e){console.error(e);}})()">
                                            <i data-lucide="copy" class="size-4"></i>
                                        </button>
                                        @endif
                                    </div>
                                    @error('cardBranch') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                </div>
                            </section>

                            <section class="anim-pop-in" {{ ($editingCardLocked || ! ($canEditAll ?? false)) ? 'inert' : '' }}>
                                <div class="grid gap-4 md:grid-cols-3">
                                    <div>
                                        <label class="label flex items-center gap-1.5"><i data-lucide="server" class="size-3.5"></i> {{ __('app.board.system') }}</label>
                                        @php $selectedSystem = $board->systems->firstWhere('id', $cardSystemId); @endphp
                                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if ($selectedSystem)
                                                    <button type="button"
                                                            class="tag-chip card-pill-system {{ ($canEditAll ?? false) && ! $editingCardLocked ? 'tag-chip-remove' : '' }}"
                                                            style="--tag-color: {{ $selectedSystem->color }};"
                                                            @if (($canEditAll ?? false) && ! $editingCardLocked) @pointerdown="open = !open" @click="$event.detail === 0 && (open = !open)" @else disabled @endif
                                                            title="{{ $selectedSystem->name }}">
                                                        @if ($selectedSystem->iconUrl())
                                                            <img src="{{ $selectedSystem->iconUrl() }}" alt="{{ $selectedSystem->name }}" class="size-3 object-contain">
                                                        @elseif ($selectedSystem->emoji)
                                                            <span>{{ $selectedSystem->emoji }}</span>
                                                        @endif
                                                        {{ $selectedSystem->name }}
                                                    </button>
                                                @endif

                                                @if (! $selectedSystem && ! $editingCardLocked && ($canEditAll ?? false))
                                                    <button type="button"
                                                            class="avatar-pick avatar-pick-add pick-add-pill shrink-0"
                                                            @pointerdown="open = !open"
                                                            @click="$event.detail === 0 && (open = !open)"
                                                            :class="{ 'avatar-pick-add-active': open }"
                                                            :aria-expanded="open.toString()"
                                                            aria-haspopup="menu"
                                                            aria-label="{{ __('app.board.system') }}"
                                                            title="{{ __('app.board.system') }}">
                                                        <i data-lucide="plus" class="size-4"></i>
                                                    </button>
                                                @elseif (! $selectedSystem)
                                                    <span class="inline-flex items-center gap-1 rounded-full border border-dashed border-slate-300 px-2.5 py-1 text-xs text-slate-400">
                                                        <i data-lucide="server" class="size-3"></i>{{ __('app.board.none') }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div x-show="open" x-cloak
                                                 x-transition.opacity.duration.100ms
                                                 class="assign-popover">
                                                <p class="px-3 pb-1 pt-3 text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                                    {{ __('app.board.system') }}
                                                </p>
                                                <div class="modal-scroll flex max-h-56 flex-wrap gap-1.5 overflow-y-auto px-3 pb-3">
                                                    <button type="button"
                                                            class="pick-option {{ $cardSystemId === null ? 'pick-option-active' : '' }}"
                                                            style="--pick-color: #94a3b8;"
                                                            wire:click="$set('cardSystemId', null)">
                                                        {{ __('app.board.none') }}
                                                    </button>
                                                    @forelse ($board->systems as $system)
                                                        <label class="pick-option" style="--pick-color: {{ $system->color }};" title="{{ $system->name }}">
                                                            <input type="radio" class="sr-only" name="system-pick" value="{{ $system->id }}"
                                                                   wire:model.live="cardSystemId" wire:loading.attr="disabled">
                                                            @if ($system->iconUrl())
                                                                <img src="{{ $system->iconUrl() }}" alt="{{ $system->name }}" class="size-4 object-contain">
                                                            @elseif ($system->emoji)
                                                                <span>{{ $system->emoji }}</span>
                                                            @endif
                                                            {{ $system->name }}
                                                        </label>
                                                    @empty
                                                    @endforelse
                                                </div>
                                            </div>
                                        </div>
                                        @error('cardSystemId') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="label flex items-center gap-1.5"><i data-lucide="flag" class="size-3.5"></i> {{ __('app.board.priority') }}</label>
                                        @php $selectedPriority = $board->priorities->firstWhere('id', $cardPriorityId); @endphp
                                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if ($selectedPriority)
                                                    <button type="button"
                                                            class="priority-chip {{ ($canEditAll ?? false) && ! $editingCardLocked ? 'priority-chip-remove' : '' }}"
                                                            style="--priority-color: {{ $selectedPriority->color }};"
                                                            @if (($canEditAll ?? false) && ! $editingCardLocked) @pointerdown="open = !open" @click="$event.detail === 0 && (open = !open)" @else disabled @endif
                                                            title="{{ $selectedPriority->name }}">
                                                        <i data-lucide="flag" class="size-3"></i> {{ $selectedPriority->name }}
                                                    </button>
                                                @endif

                                                @if (! $selectedPriority && ! $editingCardLocked && ($canEditAll ?? false))
                                                    <button type="button"
                                                            class="avatar-pick avatar-pick-add pick-add-pill shrink-0"
                                                            @pointerdown="open = !open"
                                                            @click="$event.detail === 0 && (open = !open)"
                                                            :class="{ 'avatar-pick-add-active': open }"
                                                            :aria-expanded="open.toString()"
                                                            aria-haspopup="menu"
                                                            aria-label="{{ __('app.board.priority') }}"
                                                            title="{{ __('app.board.priority') }}">
                                                        <i data-lucide="plus" class="size-4"></i>
                                                    </button>
                                                @elseif (! $selectedPriority)
                                                    <span class="inline-flex items-center gap-1 rounded-full border border-dashed border-slate-300 px-2.5 py-1 text-xs text-slate-400">
                                                        <i data-lucide="flag" class="size-3"></i>{{ __('app.board.none') }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div x-show="open" x-cloak
                                                 x-transition.opacity.duration.100ms
                                                 class="assign-popover">
                                                <p class="px-3 pb-1 pt-3 text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                                    {{ __('app.board.priority') }}
                                                </p>
                                                <div class="modal-scroll flex max-h-56 flex-wrap gap-1.5 overflow-y-auto px-3 pb-3">
                                                    <button type="button"
                                                            class="pick-option {{ $cardPriorityId === null ? 'pick-option-active' : '' }}"
                                                            style="--pick-color: #94a3b8;"
                                                            wire:click="$set('cardPriorityId', null)">
                                                        {{ __('app.board.none') }}
                                                    </button>
                                                    @forelse ($board->priorities as $priority)
                                                        <label class="pick-option" style="--pick-color: {{ $priority->color }};" title="{{ $priority->name }}">
                                                            <input type="radio" class="sr-only" name="priority-pick" value="{{ $priority->id }}"
                                                                   wire:model.live="cardPriorityId" wire:loading.attr="disabled">
                                                            <span class="pick-dot" style="background: {{ $priority->color }};"></span>
                                                            {{ $priority->name }}
                                                        </label>
                                                    @empty
                                                    @endforelse
                                                </div>
                                            </div>
                                        </div>
                                        @error('cardPriorityId') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="label flex items-center gap-1.5"><i data-lucide="layers" class="size-3.5"></i> {{ __('app.board.type') }}</label>
                                        @php $selectedType = $board->types->firstWhere('id', $cardTypeId); @endphp
                                        <div class="relative" x-data="floatMenu" @click.outside="close(false)">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if ($selectedType)
                                                    <button type="button"
                                                            class="tag-chip {{ ($canEditAll ?? false) && ! $editingCardLocked ? 'tag-chip-remove' : '' }}"
                                                            style="--tag-color: {{ $selectedType->color }};"
                                                            @if (($canEditAll ?? false) && ! $editingCardLocked) x-ref="anchor" @pointerdown="toggle()" @click="$event.detail === 0 && toggle()" @else disabled @endif
                                                            title="{{ $selectedType->name }}">
                                                        @if ($selectedType->emoji) <span>{{ $selectedType->emoji }}</span> @endif
                                                        {{ $selectedType->name }}
                                                    </button>
                                                @endif

                                                @if (! $selectedType && ! $editingCardLocked && ($canEditAll ?? false))
                                                    <button type="button"
                                                            class="avatar-pick avatar-pick-add pick-add-pill shrink-0"
                                                            x-ref="anchor"
                                                            @pointerdown="toggle()"
                                                            @click="$event.detail === 0 && toggle()"
                                                            :class="{ 'avatar-pick-add-active': open }"
                                                            :aria-expanded="open.toString()"
                                                            aria-haspopup="menu"
                                                            aria-label="{{ __('app.board.type') }}"
                                                            title="{{ __('app.board.type') }}">
                                                        <i data-lucide="plus" class="size-4"></i>
                                                    </button>
                                                @elseif (! $selectedType)
                                                    <span class="inline-flex items-center gap-1 rounded-full border border-dashed border-slate-300 px-2.5 py-1 text-xs text-slate-400">
                                                        <i data-lucide="layers" class="size-3"></i>{{ __('app.board.none') }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div x-show="open" x-cloak
                                                 x-ref="panel"
                                                 wire:ignore.self
                                                 x-transition.opacity.duration.100ms
                                                 class="assign-popover">
                                                <p class="px-3 pb-1 pt-3 text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                                    {{ __('app.board.type') }}
                                                </p>
                                                <div class="modal-scroll flex max-h-56 flex-wrap gap-1.5 overflow-y-auto px-3 pb-3">
                                                    <button type="button"
                                                            class="pick-option {{ $cardTypeId === null ? 'pick-option-active' : '' }}"
                                                            style="--pick-color: #94a3b8;"
                                                            wire:click="$set('cardTypeId', null)">
                                                        {{ __('app.board.none') }}
                                                    </button>
                                                    @forelse ($board->types as $type)
                                                        <label class="pick-option" style="--pick-color: {{ $type->color }};" title="{{ $type->name }}">
                                                            <input type="radio" class="sr-only" name="type-pick" value="{{ $type->id }}"
                                                                   wire:model.live="cardTypeId" wire:loading.attr="disabled">
                                                            @if ($type->emoji) <span>{{ $type->emoji }}</span> @endif
                                                            {{ $type->name }}
                                                        </label>
                                                    @empty
                                                    @endforelse
                                                </div>
                                            </div>
                                        </div>
                                        @error('cardTypeId') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </section>

                            @if ($board->tags->isNotEmpty())
                                <section class="anim-pop-in" {{ ($editingCardLocked || ! ($canEditAll ?? false)) ? 'inert' : '' }}>
                                    <div class="section-header">
                                        <i data-lucide="tags" class="size-3.5"></i>
                                        <span>{{ __('app.board.tags') }}</span>
                                    </div>
                                    @php $selectedTags = $board->tags->whereIn('id', $cardTagIds); @endphp
                                    <div class="relative" x-data="floatMenu" @click.outside="close(false)">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach ($selectedTags as $tag)
                                                <button type="button"
                                                        class="tag-chip tag-chip-remove"
                                                        style="--tag-color: {{ $tag->color }};"
                                                        wire:click="removeTag({{ $tag->id }})"
                                                        wire:loading.attr="disabled"
                                                        title="{{ __('app.board.tag_remove') }} · {{ $tag->name }}">
                                                    @if ($tag->emoji) <span>{{ $tag->emoji }}</span> @endif
                                                    {{ $tag->name }}
                                                </button>
                                            @endforeach

                                            @if (! $editingCardLocked && ($canEditAll ?? false))
                                            <button type="button"
                                                    x-ref="anchor"
                                                    class="avatar-pick avatar-pick-add pick-add-pill shrink-0"
                                                    @pointerdown="toggle()"
                                                    @click="$event.detail === 0 && toggle()"
                                                    :class="{ 'avatar-pick-add-active': open }"
                                                    :aria-expanded="open.toString()"
                                                    aria-haspopup="menu"
                                                    aria-label="{{ __('app.board.tags') }}"
                                                    title="{{ __('app.board.tags') }}">
                                                <i data-lucide="plus" class="size-4"></i>
                                            </button>
                                            @elseif ($selectedTags->isEmpty())
                                            <span class="inline-flex items-center gap-1 rounded-full border border-dashed border-slate-300 px-2.5 py-1 text-xs text-slate-400">
                                                <i data-lucide="tags" class="size-3"></i>{{ __('app.board.none') }}
                                            </span>
                                            @endif
                                        </div>

                                        <div x-show="open" x-cloak
                                             x-ref="panel"
                                             wire:ignore.self
                                             x-transition.opacity.duration.100ms
                                             class="assign-popover">
                                            <p class="px-3 pb-1 pt-3 text-[0.65rem] font-bold uppercase tracking-wider text-slate-400">
                                                {{ __('app.board.tags') }}
                                            </p>
                                            <div class="modal-scroll flex max-h-56 flex-wrap gap-1.5 overflow-y-auto px-3 pb-3">
                                                @forelse ($board->tags as $tag)
                                                    <label class="tag-option" style="--tag-color: {{ $tag->color }};" title="{{ $tag->name }}">
                                                        <input type="checkbox" class="sr-only" value="{{ $tag->id }}"
                                                               wire:model.live="cardTagIds" wire:loading.attr="disabled">
                                                        @if ($tag->emoji) <span class="tag-option-emoji">{{ $tag->emoji }}</span> @endif
                                                        <span>{{ $tag->name }}</span>
                                                    </label>
                                                @empty
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                    @error('cardTagIds') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                </section>
                            @endif

                            @if ($creatingColumnId !== null)
                                @php
                                    $pendingChecklistTotal = count($pendingChecklist);
                                    $pendingChecklistDone = collect($pendingChecklist)->where('is_done', true)->count();
                                    $pendingChecklistPercent = $pendingChecklistTotal > 0 ? round($pendingChecklistDone / $pendingChecklistTotal * 100) : 0;
                                @endphp

                                <section class="anim-pop-in" {{ ($editingCardLocked || (! ($canManageChecklist ?? false) && ! ($canToggleChecklist ?? false))) ? 'inert' : '' }}>
                                    <div class="section-header">
                                        <i data-lucide="list-checks" class="size-3.5"></i>
                                        <span>{{ __('app.board.checklist') }}</span>
                                        @if ($pendingChecklistTotal > 0)
                                            <span class="ml-auto text-xs font-medium text-slate-400">{{ $pendingChecklistDone }}/{{ $pendingChecklistTotal }} · {{ $pendingChecklistPercent }}%</span>
                                        @endif
                                    </div>

                                    @if ($pendingChecklistTotal > 0)
                                        <div class="mb-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full bg-kanban-primary transition-all duration-500 ease-out"
                                                 style="width: {{ $pendingChecklistPercent }}%"></div>
                                        </div>

                                        <ul class="mb-3 space-y-1">
                                            @foreach ($pendingChecklist as $item)
                                                <li wire:key="pending-checklist-{{ $item['id'] }}"
                                                    class="group flex items-start gap-2 rounded-lg px-1.5 py-1 transition hover:bg-slate-100">
                                                    <button type="button"
                                                            wire:click="togglePendingChecklistItem('{{ $item['id'] }}')"
                                                            class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded border transition-all duration-150 hover:scale-110 {{ $item['is_done'] ? 'border-kanban-primary bg-kanban-primary text-white' : 'border-slate-300 bg-white' }}"
                                                            aria-pressed="{{ $item['is_done'] ? 'true' : 'false' }}">
                                                        @if ($item['is_done'])
                                                            <i data-lucide="check" class="size-3"></i>
                                                        @endif
                                                    </button>
                                                    <span class="flex-1 text-sm leading-snug {{ $item['is_done'] ? 'text-slate-400 line-through' : 'text-slate-700' }}">{{ $item['title'] }}</span>
                                                    <button type="button" wire:click="removePendingChecklistItem('{{ $item['id'] }}')"
                                                            class="shrink-0 rounded-md p-1.5 text-slate-300 opacity-0 transition group-hover:opacity-100 hover:bg-red-50 hover:text-red-500"
                                                            aria-label="{{ __('app.board.checklist_delete') }}">
                                                        <i data-lucide="x" class="size-3.5"></i>
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <div class="mb-3 flex items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-100/60 px-3 py-3.5 text-sm text-slate-400">
                                            <i data-lucide="list-checks" class="size-4"></i>
                                            <span>{{ __('app.board.checklist_empty') }}</span>
                                        </div>
                                    @endif

                                    <div class="flex gap-2">
                                        <input type="text" wire:model="newChecklistItem"
                                               wire:keydown.enter.prevent="addPendingChecklistItem"
                                               class="input flex-1 @error('newChecklistItem') input-error @enderror"
                                               placeholder="{{ __('app.board.checklist_placeholder') }}" maxlength="255">
                                        <button type="button" class="btn btn-outline btn-sm shrink-0 px-2.5"
                                                wire:click="addPendingChecklistItem"
                                                aria-label="{{ __('app.board.checklist_add') }}">
                                            <i data-lucide="plus" class="size-4"></i>
                                        </button>
                                    </div>
                                    @error('newChecklistItem') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                </section>

                                <section class="anim-pop-in">
                                    <div class="section-header">
                                        <i data-lucide="paperclip" class="size-3.5"></i>
                                        <span>{{ __('app.board.attachments') }}</span>
                                        <span class="card-meta-pill ml-auto">{{ count($pendingAttachments) }}</span>
                                    </div>

                                    @if ($pendingAttachments !== [])
                                        @php
                                            $lightboxItems = $this->lightboxItems($pendingAttachments);
                                            $lbJson = $this->lightboxJson($lightboxItems);
                                            @endphp
                                        <ul class="mb-3 space-y-1.5">
                                            @foreach ($pendingAttachments as $attachment)
                                                @php
                                                    $lbIndex = array_search($attachment['url'], array_column($lightboxItems, 'url'), true);
                                                    $lbLink = $lbIndex !== false;
                                                @endphp
                                                <li wire:key="pending-attachment-{{ $attachment['id'] }}"
                                                    class="group flex items-center gap-2.5 rounded-lg border border-slate-100 bg-white px-2.5 py-2 transition hover:border-slate-200 hover:bg-slate-100">
                                                    @if ($attachment['is_image'] && $lbLink)
                                                        <a href="{{ $attachment['url'] }}" @click.prevent="$store.lightbox.openLightbox({{ $lbJson }}, {{ $lbIndex }})"
                                                           class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100"
                                                           aria-label="{{ $attachment['original_name'] }}" title="{{ $attachment['original_name'] }}">
                                                            <img src="{{ $attachment['url'] }}" alt="{{ $attachment['original_name'] }}"
                                                                 loading="lazy" class="size-full object-cover">
                                                        </a>
                                                    @elseif ($attachment['is_image'])
                                                        <a href="{{ $attachment['url'] }}" target="_blank" rel="noopener"
                                                           class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100"
                                                           aria-label="{{ $attachment['original_name'] }}">
                                                            <img src="{{ $attachment['url'] }}" alt="{{ $attachment['original_name'] }}"
                                                                 loading="lazy" class="size-full object-cover">
                                                        </a>
                                                    @elseif ($lbLink)
                                                        <a href="{{ $attachment['url'] }}" @click.prevent="$store.lightbox.openLightbox({{ $lbJson }}, {{ $lbIndex }})"
                                                           class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100 text-slate-400"
                                                           aria-label="{{ $attachment['original_name'] }}" title="{{ $attachment['original_name'] }}">
                                                            <i data-lucide="{{ $attachment['mime_type'] === 'application/pdf' ? 'file-text' : 'play' }}" class="size-4.5"></i>
                                                        </a>
                                                    @else
                                                        <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                                                            <i data-lucide="file-text" class="size-4.5"></i>
                                                        </div>
                                                    @endif

                                                    <div class="min-w-0 flex-1">
                                                        @if ($lbLink)
                                                            <a href="{{ $attachment['url'] }}" @click.prevent="$store.lightbox.openLightbox({{ $lbJson }}, {{ $lbIndex }})"
                                                               class="block truncate text-sm font-semibold text-slate-700 transition hover:text-kanban-primary"
                                                               title="{{ $attachment['original_name'] }}">{{ $attachment['original_name'] }}</a>
                                                        @else
                                                            <a href="{{ $attachment['url'] }}" target="_blank" rel="noopener"
                                                               class="block truncate text-sm font-semibold text-slate-700 transition hover:text-kanban-primary"
                                                               title="{{ $attachment['original_name'] }}">{{ $attachment['original_name'] }}</a>
                                                        @endif
                                                        <span class="text-xs text-slate-400">{{ $attachment['size_label'] }} · {{ $attachment['user_name'] }} · {{ $attachment['created_at'] }}</span>
                                                    </div>

                                                    <a href="{{ $attachment['url'] }}" download="{{ $attachment['original_name'] }}"
                                                       class="shrink-0 rounded-md p-1.5 text-slate-300 opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100 hover:bg-slate-100 hover:text-slate-600"
                                                       aria-label="{{ __('app.board.download') }}">
                                                        <i data-lucide="download" class="size-3.5"></i>
                                                    </a>

                                                    @if ($attachment['can_delete'])
                                                        <button type="button" wire:click="removePendingAttachment('{{ $attachment['id'] }}')"
                                                                class="shrink-0 rounded-md p-1.5 text-slate-300 opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100 hover:bg-red-50 hover:text-red-500"
                                                                aria-label="{{ __('app.board.attachment_delete') }}">
                                                            <i data-lucide="trash-2" class="size-3.5"></i>
                                                        </button>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <div class="mb-3 flex items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-100/60 px-3 py-3.5 text-sm text-slate-400">
                                            <i data-lucide="paperclip" class="size-4"></i>
                                            <span>{{ __('app.board.attachments_empty') }}</span>
                                        </div>
                                    @endif

                                    <div x-data="attachmentUpload()" data-too-large-msg="{{ __('app.board.attachment_too_large') }}">
                                        <input type="file" x-ref="fileInput" multiple class="hidden"
                                               @change="handleAttachment($event)">
                                        <button type="button"
                                                @click="$refs.fileInput.click()"
                                                x-show="!processing && !uploading"
                                                class="flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 px-3 py-2.5 text-sm font-medium text-slate-500 shadow-sm transition hover:border-kanban-primary hover:bg-kanban-primary-light/40 hover:text-kanban-primary">
                                            <i data-lucide="upload" class="size-4"></i>
                                            {{ __('app.board.attachment_add') }}
                                        </button>
                                        <div x-show="processing || uploading" x-cloak x-transition.opacity
                                             class="flex w-full items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-500">
                                            <i data-lucide="loader-circle" class="size-4 animate-spin"></i>
                                            <span x-text="processing ? '{{ __('app.board.attachment_processing') }}' : '{{ __('app.board.attachment_uploading') }}'"></span>
                                        </div>
                                        @error('newCardAttachment') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </section>
                            @endif

                            @if ($creatingColumnId === null)
                                @php
                                    $checklistTotal = count($cardChecklist);
                                    $checklistDone = collect($cardChecklist)->where('is_done', true)->count();
                                    $checklistPercent = $checklistTotal > 0 ? round($checklistDone / $checklistTotal * 100) : 0;
                                @endphp
                                <section class="anim-pop-in" {{ ($editingCardLocked || (! ($canManageChecklist ?? false) && ! ($canToggleChecklist ?? false))) ? 'inert' : '' }}>
                                    <div class="section-header">
                                        <i data-lucide="list-checks" class="size-3.5"></i>
                                        <span>{{ __('app.board.checklist') }}</span>
                                        @if ($checklistTotal > 0)
                                            <span class="ml-auto text-xs font-medium text-slate-400">{{ $checklistDone }}/{{ $checklistTotal }} · {{ $checklistPercent }}%</span>
                                        @endif
                                    </div>

                                    @if ($checklistTotal > 0)
                                        <div class="mb-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full bg-kanban-primary transition-all duration-500 ease-out"
                                                 style="width: {{ $checklistPercent }}%"></div>
                                        </div>

                                        <ul class="mb-3 space-y-1">
                                            @foreach ($cardChecklist as $item)
                                                <li wire:key="checklist-item-{{ $item['id'] }}"
                                                    class="group flex items-start gap-2 rounded-lg px-1.5 py-1 transition hover:bg-slate-100">
                                                    @if ($editingChecklistItemId === $item['id'])
                                                        <div class="flex min-w-0 flex-1 items-stretch gap-2">
                                                            <input type="text" wire:model="editingChecklistItemBody"
                                                                   wire:keydown.enter.prevent="updateChecklistItem"
                                                                   class="input flex-1 @error('editingChecklistItemBody') input-error @enderror"
                                                                   placeholder="{{ __('app.board.checklist_placeholder') }}" maxlength="255">
                                                            <button type="button" wire:click="updateChecklistItem"
                                                                    class="inline-flex shrink-0 items-center justify-center rounded-lg bg-kanban-primary px-2.5 text-xs font-semibold text-white transition hover:opacity-90"
                                                                    aria-label="{{ __('app.board.checklist_save') }}">
                                                                <i data-lucide="check" class="size-3.5"></i>
                                                            </button>
                                                            <button type="button" wire:click="cancelEditChecklistItem"
                                                                    class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-500 transition hover:bg-slate-100"
                                                                    aria-label="{{ __('app.board.cancel') }}">
                                                                <i data-lucide="x" class="size-3.5"></i>
                                                            </button>
                                                        </div>
                                                        @error('editingChecklistItemBody') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                                    @else
                                                        <button type="button"
                                                                wire:click="toggleChecklistItem({{ $item['id'] }})"
                                                                @disabled(! $canToggleChecklist)
                                                                class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded border transition-all duration-150 hover:scale-110 disabled:cursor-not-allowed disabled:opacity-60 {{ $item['is_done'] ? 'border-kanban-primary bg-kanban-primary text-white' : 'border-slate-300 bg-white' }}"
                                                                aria-pressed="{{ $item['is_done'] ? 'true' : 'false' }}">
                                                            @if ($item['is_done'])
                                                                <i data-lucide="check" class="size-3"></i>
                                                            @endif
                                                        </button>
                                                        <span class="flex-1 text-sm leading-snug {{ $item['is_done'] ? 'text-slate-400 line-through' : 'text-slate-700' }}">{{ $item['title'] }}</span>
                                                        @if ($canManageChecklist)
                                                            <span class="flex shrink-0 items-center gap-0.5 text-slate-300 opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100">
                                                                <button type="button" wire:click="moveChecklistItem({{ $item['id'] }}, -1)"
                                                                        class="rounded-md p-0.5 transition hover:bg-slate-200 hover:text-slate-600"
                                                                        @disabled($loop->first)
                                                                        aria-label="{{ __('app.board.checklist_move_up') }}">
                                                                    <i data-lucide="chevron-up" class="size-3.5"></i>
                                                                </button>
                                                                <button type="button" wire:click="moveChecklistItem({{ $item['id'] }}, 1)"
                                                                        class="rounded-md p-0.5 transition hover:bg-slate-200 hover:text-slate-600"
                                                                        @disabled($loop->last)
                                                                        aria-label="{{ __('app.board.checklist_move_down') }}">
                                                                    <i data-lucide="chevron-down" class="size-3.5"></i>
                                                                </button>
                                                                <button type="button" wire:click="startEditChecklistItem({{ $item['id'] }})"
                                                                        class="rounded-md p-0.5 transition hover:bg-slate-200 hover:text-slate-600"
                                                                        aria-label="{{ __('app.board.checklist_edit') }}">
                                                                    <i data-lucide="pencil" class="size-3.5"></i>
                                                                </button>
                                                                <button type="button" wire:click="deleteChecklistItem({{ $item['id'] }})"
                                                                        class="rounded-md p-0.5 transition hover:bg-red-50 hover:text-red-500"
                                                                        aria-label="{{ __('app.board.checklist_delete') }}">
                                                                    <i data-lucide="x" class="size-3.5"></i>
                                                                </button>
                                                            </span>
                                                        @endif
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <div class="mb-3 flex items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-100/60 px-3 py-3.5 text-sm text-slate-400">
                                            <i data-lucide="list-checks" class="size-4"></i>
                                            <span>{{ __('app.board.checklist_empty') }}</span>
                                        </div>
                                    @endif

                                    @if ($canManageChecklist)
                                        <div class="flex gap-2">
                                            <input type="text" wire:model="newChecklistItem"
                                                   wire:keydown.enter.prevent="addChecklistItem"
                                                   class="input flex-1 @error('newChecklistItem') input-error @enderror"
                                                   placeholder="{{ __('app.board.checklist_placeholder') }}" maxlength="255">
                                            <button type="button" class="btn btn-outline btn-sm shrink-0 px-2.5"
                                                    wire:click="addChecklistItem"
                                                    aria-label="{{ __('app.board.checklist_add') }}">
                                                <i data-lucide="plus" class="size-4"></i>
                                            </button>
                                        </div>
                                        @error('newChecklistItem') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                    @endif
                                </section>

                                <section class="anim-pop-in">
                                    <div class="section-header">
                                        <i data-lucide="paperclip" class="size-3.5"></i>
                                        <span>{{ __('app.board.attachments') }}</span>
                                        <span class="card-meta-pill ml-auto">{{ count($cardAttachments) }}</span>
                                    </div>

                                    @if ($cardAttachments !== [])
                                        @php
                                            $lightboxItems = $this->lightboxItems($cardAttachments);
                                            $lbJson = $this->lightboxJson($lightboxItems);
                                            @endphp
                                        <ul class="mb-3 space-y-1.5">
                                            @foreach ($cardAttachments as $attachment)
                                                @php
                                                    $lbIndex = array_search($attachment['url'], array_column($lightboxItems, 'url'), true);
                                                    $lbLink = $lbIndex !== false;
                                                @endphp
                                                <li wire:key="attachment-{{ $attachment['id'] }}"
                                                    class="group flex items-center gap-2.5 rounded-lg border border-slate-100 bg-white px-2.5 py-2 transition hover:border-slate-200 hover:bg-slate-100">
                                                    @if ($attachment['is_image'] && $lbLink)
                                                        <a href="{{ $attachment['url'] }}" @click.prevent="$store.lightbox.openLightbox({{ $lbJson }}, {{ $lbIndex }})"
                                                           class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100"
                                                           aria-label="{{ $attachment['original_name'] }}" title="{{ $attachment['original_name'] }}">
                                                            <img src="{{ $attachment['url'] }}" alt="{{ $attachment['original_name'] }}"
                                                                 loading="lazy" class="size-full object-cover">
                                                        </a>
                                                    @elseif ($attachment['is_image'])
                                                        <a href="{{ $attachment['url'] }}" target="_blank" rel="noopener"
                                                           class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100"
                                                           aria-label="{{ $attachment['original_name'] }}">
                                                            <img src="{{ $attachment['url'] }}" alt="{{ $attachment['original_name'] }}"
                                                                 loading="lazy" class="size-full object-cover">
                                                        </a>
                                                    @elseif ($lbLink)
                                                        <a href="{{ $attachment['url'] }}" @click.prevent="$store.lightbox.openLightbox({{ $lbJson }}, {{ $lbIndex }})"
                                                           class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100 text-slate-400"
                                                           aria-label="{{ $attachment['original_name'] }}" title="{{ $attachment['original_name'] }}">
                                                            <i data-lucide="{{ $attachment['mime_type'] === 'application/pdf' ? 'file-text' : 'play' }}" class="size-4.5"></i>
                                                        </a>
                                                    @else
                                                        <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                                                            <i data-lucide="file-text" class="size-4.5"></i>
                                                        </div>
                                                    @endif

                                                    <div class="min-w-0 flex-1">
                                                        @if ($lbLink)
                                                            <a href="{{ $attachment['url'] }}" @click.prevent="$store.lightbox.openLightbox({{ $lbJson }}, {{ $lbIndex }})"
                                                               class="block truncate text-sm font-semibold text-slate-700 transition hover:text-kanban-primary"
                                                               title="{{ $attachment['original_name'] }}">{{ $attachment['original_name'] }}</a>
                                                        @else
                                                            <a href="{{ $attachment['url'] }}" target="_blank" rel="noopener"
                                                               class="block truncate text-sm font-semibold text-slate-700 transition hover:text-kanban-primary"
                                                               title="{{ $attachment['original_name'] }}">{{ $attachment['original_name'] }}</a>
                                                        @endif
                                                        <span class="text-xs text-slate-400">{{ $attachment['size_label'] }} · {{ $attachment['user_name'] }} · {{ $attachment['created_at'] }}</span>
                                                    </div>

                                                    <a href="{{ route('attachments.download', $attachment['id']) }}"
                                                       class="shrink-0 rounded-md p-1.5 text-slate-300 opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100 hover:bg-slate-100 hover:text-slate-600"
                                                       aria-label="{{ __('app.board.download') }}">
                                                        <i data-lucide="download" class="size-3.5"></i>
                                                    </a>

                                                    @if ($attachment['can_delete'] && ! $editingCardLocked)
                                                        <button type="button" x-data
                                                                @click="$confirm('{{ js_quote(__('app.board.attachment_delete_confirm')) }}').then(ok => ok && $wire.deleteAttachment({{ $attachment['id'] }}))"
                                                                class="shrink-0 rounded-md p-1.5 text-slate-300 opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100 hover:bg-red-50 hover:text-red-500"
                                                                aria-label="{{ __('app.board.attachment_delete') }}">
                                                            <i data-lucide="trash-2" class="size-3.5"></i>
                                                        </button>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <div class="mb-3 flex items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-100/60 px-3 py-3.5 text-sm text-slate-400">
                                            <i data-lucide="paperclip" class="size-4"></i>
                                            <span>{{ __('app.board.attachments_empty') }}</span>
                                        </div>
                                    @endif

                                    @if ($canAttach)
                                        <div x-data="attachmentUpload()" data-too-large-msg="{{ __('app.board.attachment_too_large') }}">
                                            <input type="file" x-ref="fileInput" multiple class="hidden"
                                                   @change="handleAttachment($event)">
                                            <button type="button"
                                                    @click="$refs.fileInput.click()"
                                                    x-show="!processing && !uploading"
                                                    class="flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 px-3 py-2.5 text-sm font-medium text-slate-500 shadow-sm transition hover:border-kanban-primary hover:bg-kanban-primary-light/40 hover:text-kanban-primary">
                                                <i data-lucide="upload" class="size-4"></i>
                                                {{ __('app.board.attachment_add') }}
                                            </button>
                                            <div x-show="processing || uploading" x-cloak x-transition.opacity
                                                 class="flex w-full items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-500">
                                                <i data-lucide="loader-circle" class="size-4 animate-spin"></i>
                                                <span x-text="processing ? '{{ __('app.board.attachment_processing') }}' : '{{ __('app.board.attachment_uploading') }}'"></span>
                                            </div>
                                            @error('newCardAttachment') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                        </div>
                                    @endif
                                </section>
                            @endif
                            </div>
                        </div>

                        @if ($creatingColumnId === null)
                            <div class="modal-scroll flex flex-col md:w-[30rem] md:min-h-0 md:shrink-0 md:border-l md:border-slate-100 md:pl-5 lg:w-[36rem]">
                                <div class="section-header shrink-0">
                                    <i data-lucide="message-square" class="size-3.5"></i>
                                    <span>{{ __('app.board.comments') }}</span>
                                    @php
                                        $commentsOrderLabel = $commentsOldestFirst
                                            ? __('app.board.comments_sort_recent')
                                            : __('app.board.comments_sort_oldest');
                                    @endphp
                                    <div class="ml-auto flex items-center gap-1.5">
                                        <button type="button" class="btn btn-ghost btn-sm px-1.5"
                                                wire:click="toggleCommentsOrder"
                                                wire:loading.attr="disabled"
                                                title="{{ $commentsOrderLabel }}"
                                                aria-label="{{ $commentsOrderLabel }}">
                                            <i data-lucide="arrow-down-up" class="size-4"></i>
                                        </button>
                                        <span class="card-meta-pill">{{ count($cardComments) }}</span>
                                    </div>
                                </div>

                                <div class="modal-scroll min-h-0 flex-1 space-y-3 md:overflow-y-auto"
                                     x-on:comment-added.window="if ($event.detail?.reply) return; $el.scrollTo({ top: 0, behavior: 'smooth' })"
                                     x-on:comment-received.window="if ($event.detail?.reply) return; $el.scrollTo({ top: 0, behavior: 'smooth' })">
                                @if ($cardComments !== [])
                                    <ul class="space-y-3">
                                        @foreach ($cardComments as $comment)
                                            <li wire:key="comment-{{ $comment['id'] }}">
                                                @include('livewire.board.partials.comment', ['comment' => $comment])
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <div class="flex items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-100/60 px-3 py-3.5 text-sm text-slate-400">
                                        <i data-lucide="message-square" class="size-4"></i>
                                        <span>{{ __('app.board.comments_empty') }}</span>
                                    </div>
                                @endif
                                </div>

                                @if (! $editingCardLocked)
                                <div class="mt-4 shrink-0"
                                     x-data="{ composing: false, draft: @js($newComment ?? ''), remaining: {{ 10000 - mb_strlen($newComment ?? '') }} }"
                                     @comment-added.window="composing = false; draft = ''; remaining = 10000"
                                     @card-modal-closed.window="composing = false; draft = ''; remaining = 10000">
                                    <button type="button"
                                            x-show="!composing"
                                            x-cloak
                                            @click="composing = true; $nextTick(() => document.getElementById('new-comment-input')?.focus())"
                                            class="flex w-full items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-400 shadow-sm transition hover:border-slate-400 hover:bg-slate-100"
                                            aria-label="{{ __('app.board.comment_hint') }}">
                                        <i data-lucide="message-square" class="size-4 shrink-0"></i>
                                        <span>{{ __('app.board.comment_hint') }}</span>
                                    </button>

                                    {{-- Saida sem fade: o botao de placeholder aparece na hora e
                                         os dois ficariam visiveis durante a transicao. --}}
                                    <div x-show="composing" x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0"
                                         x-transition:enter-end="opacity-100">
                                        <x-mention :users="$boardMemberOptions">
                                            <textarea id="new-comment-input" wire:model="newComment"
                                                      rows="{{ max(mb_substr_count($newComment ?? '', "\n") + 1, 3) }}" maxlength="10000"
                                                      style="resize: none;"
                                                      class="input @error('newComment') input-error @enderror"
                                                      placeholder="{{ __('app.board.comment_hint') }}"
                                                      @input="draft = $event.target.value; remaining = 10000 - [...draft].length"
                                                      @keydown.ctrl.enter.prevent="if (draft.trim()) $wire.addComment()"
                                                      @keydown.escape="composing = false"></textarea>
                                        </x-mention>
                                        @error('newComment') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2">
                                            <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                                                <x-markdown-help />
                                                <span class="text-xs font-medium text-slate-400" x-text="remaining.toLocaleString(@js(str_replace('_', '-', app()->getLocale()))) + ' {{ __('app.board.chars_left') }}'"></span>
                                            </div>
                                            <div class="ml-auto flex min-w-0 max-w-full flex-wrap items-center gap-2">
                                                <button type="button"
                                                        class="btn btn-outline btn-sm"
                                                        @click="composing = false">
                                                    {{ __('app.board.cancel') }}
                                                </button>
                                                <button type="button" class="btn btn-primary btn-sm"
                                                        wire:click="addComment"
                                                        wire:loading.attr="disabled"
                                                        wire:target="addComment"
                                                        :disabled="! draft.trim()">
                                                    <i data-lucide="message-square" class="size-4"></i> {{ __('app.board.comment_submit') }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @else
                                <div class="mt-4 flex shrink-0 items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-100/60 px-3 py-3.5 text-sm text-slate-400">
                                    <i data-lucide="lock" class="size-4"></i>
                                    <span>{{ $editingCardArchived ? __('app.board.card_archived_locked') : __('app.board.card_done_locked') }}</span>
                                </div>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div x-show="$wire.showMovePanel" x-cloak
                         x-transition.opacity.duration.150ms
                         class="shrink-0 border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('app.board.move_copy_card') }}</p>
                        <div class="flex flex-wrap items-end gap-2">
                            <div class="min-w-[180px] flex-1">
                                <span class="label">{{ __('app.board.target_board') }}</span>
                                <x-select wire:model.live="moveTargetBoardId"
                                          :placeholder="__('app.board.select_board')"
                                          none
                                          :none-label="__('app.board.select_board')"
                                          :options="$moveTargetBoards" />
                            </div>
                            <div class="min-w-[180px] flex-1">
                                <span class="label">{{ __('app.board.target_list') }}</span>
                                <x-select wire:model="moveTargetColumnId"
                                          :placeholder="__('app.board.select_column')"
                                          none
                                          :none-label="__('app.board.select_column')"
                                          :options="$moveTargetColumns" />
                            </div>
                            <div class="flex shrink-0 gap-2 pb-0.5">
                                <button type="button" class="btn btn-sm btn-danger"
                                        @click="$wire.moveCardToBoard({{ $editingCardId }})"
                                        :disabled="! $wire.moveTargetColumnId"
                                        wire:target="moveCardToBoard">
                                    <i data-lucide="corner-up-right" class="size-4"></i> {{ __('app.board.move') }}
                                </button>
                                <button type="button" class="btn btn-sm btn-outline"
                                        @click="$wire.copyCardToBoard({{ $editingCardId }})"
                                        :disabled="! $wire.moveTargetColumnId"
                                        wire:target="copyCardToBoard">
                                    <i data-lucide="copy" class="size-4"></i> {{ __('app.board.copy') }}
                                </button>
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-slate-400">{{ __('app.board.move_copy_hint') }}</p>
                    </div>
                    <div class="flex shrink-0 items-center justify-between gap-2 border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                        @if ($editingCardId)
                            <x-actions-menu>
                                @if (! $editingCardArchived && ($canDeleteCard ?? false))
                                    <button type="button" class="btn btn-sm btn-danger-ghost px-2"
                                            x-data
                                            @click="$confirm('{{ __('app.board.confirm_delete_card') }}').then(ok => ok && $wire.deleteCard({{ $editingCardId }}))">
                                        <i data-lucide="trash-2" class="size-4"></i> {{ __('app.board.delete') }}
                                    </button>
                                @endif
                                @if ($canMoveCopyCard ?? false)
                                    <button type="button" class="btn btn-sm btn-ghost px-2"
                                            wire:click="toggleMovePanel">
                                        <i data-lucide="corner-up-right" class="size-4"></i> {{ __('app.board.move_copy_card') }}
                                    </button>
                                @endif
                                @if ($editingCardArchived)
                                    @if ($canArchiveCard ?? false)
                                        <button type="button" class="btn btn-sm btn-ghost px-2"
                                                x-data
                                                @click="$wire.unarchiveCard({{ $editingCardId }})">
                                            <i data-lucide="archive-restore" class="size-4"></i> {{ __('app.board.restore_card') }}
                                        </button>
                                    @endif
                                @else
                                    @if ($canConcludeCard ?? false)
                                        @php
                                            $reopenVersion = ($editingCardDone && ! empty($editingCardVersions ?? []))
                                                ? $editingCardVersions[0]
                                                : null;
                                        @endphp
                                        <button type="button" class="btn btn-sm btn-ghost px-2"
                                                x-data
                                                @if ($reopenVersion)
                                                    @click.stop="$confirm('{{ js_quote(__('app.board.confirm_reopen_linked_version', ['version' => $reopenVersion])) }}').then(ok => ok && $wire.toggleCardDone({{ $editingCardId }}))"
                                                @else
                                                    @click.stop="$wire.toggleCardDone({{ $editingCardId }})"
                                                @endif>
                                            <i data-lucide="{{ $editingCardDone ? 'undo-2' : 'check-check' }}" class="size-4"></i>
                                            {{ $editingCardDone ? __('app.board.reopen_card') : __('app.board.mark_card_done') }}
                                        </button>
                                    @endif
                                    @if ($canArchiveCard ?? false)
                                        <button type="button" class="btn btn-sm btn-ghost px-2"
                                                x-data
                                                @click="$confirm('{{ __('app.board.confirm_archive_card') }}').then(ok => ok && $wire.archiveCard({{ $editingCardId }}))">
                                            <i data-lucide="archive" class="size-4"></i> {{ __('app.board.archive_card') }}
                                        </button>
                                    @endif
                                @endif
                                @if ($canViewHistory ?? false)
                                    <button type="button" class="btn btn-sm btn-ghost px-2" @click="$dispatch('card-log-open'); $wire.$island('logModal').openCardLog({{ $editingCardId }})">
                                        <i data-lucide="history" class="size-4"></i> {{ __('app.log.button') }}
                                    </button>
                                @endif
                            </x-actions-menu>
                        @else
                            <span></span>
                        @endif
                        <div class="flex items-center gap-2">
                            @if ($editingCardId)
                                <button type="button"
                                        class="btn btn-outline btn-sm"
                                        aria-label="{{ __('app.board.copy_card_link') }}"
                                        title="{{ __('app.board.copy_link_title') }}"
                                        data-copy-text="{{ $cardTitle }} - {{ route('boards.cards.show', [$board, $editingCardId]) }}"
                                        @click="(function(){try{var t=$el.dataset.copyText||''; if(!t)return; var doCopy=function(){ if(typeof navigator!=='undefined' && navigator.clipboard && typeof navigator.clipboard.writeText==='function'){ return navigator.clipboard.writeText(t); } var ta=document.createElement('textarea'); ta.value=t; ta.style.position='fixed'; ta.style.left='-9999px'; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); return Promise.resolve(); }; doCopy().then(function(){ try{ window.dispatchEvent(new CustomEvent('toast',{detail:{type:'success',message:'{{ addslashes(__('app.board.link_copied')) }}'}})); }catch(e){} }); }catch(e){console.error(e);}})()">
                                    <i data-lucide="copy" class="size-4"></i> {{ __('app.board.copy_ref') }}
                                </button>
                            @endif
                            @if ($creatingColumnId !== null)
                                <button type="submit" class="btn btn-primary btn-sm min-w-[120px]" wire:loading.attr="disabled" wire:target="createCard">
                                    <i data-lucide="plus" class="size-4" wire:loading.remove wire:target="createCard"></i>
                                    <i data-lucide="loader-circle" class="size-4 animate-spin" wire:loading wire:target="createCard"></i>
                                    <span wire:loading.remove wire:target="createCard">{{ __('app.board.create') }}</span>
                                    <span wire:loading wire:target="createCard">{{ __('app.board.creating') }}</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </form>

            @endisland
            </div>
        </div>

    @island(name: 'logModal', always: true)
    <div x-data="modalScroll(['$wire.showCardLogModal'])"
         @card-log-open.window="showModal()"
         x-show="opening || $wire.showCardLogModal"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="finishOpening(); $wire.showCardLogModal = false; $wire.closeCardLog()"
         class="fixed inset-0 z-[80] flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ __('app.log.title') }}">
        <div class="modal-backdrop" @click="finishOpening(); $wire.showCardLogModal = false; $wire.closeCardLog()"></div>

        <div class="relative flex max-h-[85vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <div x-show="opening" x-cloak class="absolute inset-0 z-20 flex items-center justify-center bg-white">
                <i data-lucide="loader-circle" class="size-6 animate-spin text-slate-400"></i>
            </div>
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-4 py-4 sm:px-6">
                <h5 class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                    <div class="icon-chip h-9 w-9">
                        <i data-lucide="history" class="size-4.5"></i>
                    </div>
                    {{ __('app.log.title') }}
                </h5>
                <button type="button" @click="finishOpening(); $wire.showCardLogModal = false; $wire.closeCardLog()"
                        class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>
            <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6" wire:key="card-log-{{ $cardLogCardId }}-{{ count($cardLogEntries) }}">
                @forelse ($cardLogEntries as $entry)
                    @php
                        $meta = $entry['meta'] ?? [];
                        $fmt = fn ($d) => $entry['action'] === 'date_changed' && filled($d)
                            ? \Illuminate\Support\Carbon::parse($d)->format(str_starts_with(config('app.locale', 'pt_BR'), 'pt') ? 'd/m/Y' : 'm/d/Y')
                            : null;
                        $from = $fmt($meta['from'] ?? null);
                        $to = $fmt($meta['to'] ?? null);
                        $fieldKey = 'app.log.field_'.($meta['field'] ?? 'date');
                        $field = \Illuminate\Support\Facades\Lang::has($fieldKey) ? __($fieldKey) : ($meta['field'] ?? '');
                        $empty = __('app.log.empty_value');
                        $text = match ($entry['action']) {
                            'moved' => __('app.log.moved', ['from' => $meta['from_column'] ?? __('app.log.unknown_column'), 'to' => $meta['to_column'] ?? __('app.log.unknown_column')]),
                            'date_changed' => match (true) {
                                $from === null && $to !== null => __('app.log.date_set', ['field' => $field, 'to' => $to]),
                                $to === null && $from !== null => __('app.log.date_removed', ['field' => $field, 'from' => $from]),
                                default => __('app.log.date_changed', ['field' => $field, 'from' => $from ?? $empty, 'to' => $to ?? $empty]),
                            },
                            'attachment_added' => __('app.log.attachment_added', ['name' => $meta['name'] ?? $empty]),
                            'attachment_removed' => __('app.log.attachment_removed', ['name' => $meta['name'] ?? $empty]),
                            'concluded' => __('app.log.concluded'),
                            'reopened' => __('app.log.reopened'),
                            'archived' => __('app.log.archived'),
                            'restored' => __('app.log.restored'),
                            'automation' => implode('; ', $meta['rules'] ?? []),
                            'field_changed' => __('app.log.field_changed', [
                                'field' => __('app.log.field_' . ($meta['field'] ?? 'date')),
                                'from' => $meta['from'] ?? $empty,
                                'to' => $meta['to'] ?? $empty,
                            ]),
                            'people_changed', 'tag_changed', 'checklist_changed' => __('app.log.' . ($meta['change'] ?? ''), [
                                'name' => $meta['name'] ?? '',
                                'names' => $meta['names'] ?? '',
                                'from' => $meta['from'] ?? '',
                                'to' => $meta['to'] ?? '',
                            ]),
                            default => $entry['action'],
                        };
                    @endphp
                    <div class="flex gap-3 py-3 {{ !$loop->last ? 'border-b border-slate-100' : '' }}">
                        @if ($entry['action'] === 'automation')
                            <div class="icon-chip h-8 w-8">
                                <i data-lucide="zap" class="size-4"></i>
                            </div>
                        @else
                            <x-avatar :src="$entry['actor_avatar'] ?? null" :name="$entry['actor']" size="h-8 w-8" class="shrink-0" />
                        @endif
                        <div class="min-w-0">
                            <p class="break-words text-sm text-slate-800">
                                @if ($entry['action'] !== 'automation')
                                    <span class="font-semibold">{{ $entry['actor'] }}</span>
                                @endif
                                {{ $text }}
                            </p>
                            <p class="mt-0.5 text-xs text-slate-400">{{ $entry['created_at'] }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __('app.log.empty') }}</p>
                @endforelse
            </div>
        </div>
    </div>
    @endisland

    {{-- Archived Cards Modal --}}
    <div x-data="modalScroll(['$wire.showArchivedVersionsModal'])"
         @archived-versions-open.window="showModal()"
         x-show="opening || $wire.showArchivedVersionsModal"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ __('app.board.archived_versions') }}">
        <div class="modal-backdrop"></div>

        <div class="relative flex h-[min(82vh,42rem)] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <div x-show="opening" x-cloak class="absolute inset-0 z-20 flex items-center justify-center bg-white">
                <i data-lucide="loader-circle" class="size-6 animate-spin text-slate-400"></i>
            </div>
            <div class="flex shrink-0 items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                <h5 class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                    <div class="icon-chip h-9 w-9">
                        <i data-lucide="package" class="size-4.5"></i>
                    </div>
                    {{ __('app.board.archived_versions') }}
                </h5>
                <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}"
                        @click="finishOpening(); $wire.showArchivedVersionsModal = false; $wire.closeArchivedVersions()">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>

            <div class="modal-scroll min-h-0 flex-1 overflow-y-auto px-6 py-5">
                @forelse ($archivedVersions as $version)
                    <div wire:key="archived-version-{{ $version['id'] }}"
                         class="mb-2 flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3 max-sm:flex-col max-sm:items-stretch">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $version['title'] }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $version['column'] }} ·
                                {{ trans_choice('app.board.version_tasks_count', $version['tasks_count'], ['count' => $version['tasks_count']]) }} ·
                                {{ $version['archived_at'] }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" class="btn btn-outline btn-sm"
                                    @click="$dispatch('version-modal-open'); $wire.openEditVersion({{ $version['id'] }})">
                                <i data-lucide="eye" class="size-4"></i>
                                {{ __('app.board.view') }}
                            </button>
                            <button type="button" class="btn btn-outline btn-sm shrink-0"
                                    wire:click="unarchiveVersion({{ $version['id'] }})">
                                <i data-lucide="archive-restore" class="size-4"></i>
                                {{ __('app.board.unarchive') }}
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="px-4 py-12 text-center text-sm text-slate-400">{{ __('app.board.no_archived_versions') }}</p>
                @endforelse
            </div>
        </div>
    </div>

    <div x-data="modalScroll(['$wire.showArchivedModal'])"
         @archived-cards-open.window="showModal()"
         x-show="opening || $wire.showArchivedModal"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ __('app.board.archived_cards') }}">
        <div class="modal-backdrop"></div>

        <div class="relative flex h-[min(82vh,42rem)] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <div x-show="opening" x-cloak class="absolute inset-0 z-20 flex items-center justify-center bg-white">
                <i data-lucide="loader-circle" class="size-6 animate-spin text-slate-400"></i>
            </div>
            <div class="flex shrink-0 items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                <h5 class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                    <div class="icon-chip h-9 w-9">
                        <i data-lucide="archive" class="size-4.5"></i>
                    </div>
                    {{ __('app.board.archived_cards') }}
                </h5>
                <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}"
                        @click="finishOpening(); $wire.showArchivedModal = false; $wire.closeArchivedCards()">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>

            <div class="shrink-0 border-b border-slate-100 px-6 py-3">
                <div class="relative">
                    <i data-lucide="search" wire:loading.remove wire:target="archivedSearch"
                       class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400"></i>
                    <svg wire:loading wire:target="archivedSearch"
                         class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 animate-spin text-slate-400"
                         fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <input type="text"
                           wire:model.live.debounce.200ms="archivedSearch"
                           @input="const sc = $el.closest('[role=dialog]').querySelector('.modal-scroll'); if (sc) { sc.scrollTop = 0; }"
                           class="input w-full pl-9"
                           placeholder="{{ __('app.board.archived_search_placeholder') }}"
                           aria-label="{{ __('app.board.archived_search_placeholder') }}">
                </div>
            </div>

            <div class="modal-scroll min-h-0 flex-1 space-y-3 overflow-y-auto px-6 py-5 transition-opacity duration-200"
                 x-data="{ loadingMore: false }"
                 wire:loading.class="opacity-50" wire:loading.class.delay="150ms" wire:target="archivedSearch"
                 @scroll.passive="const el = $el; if (! loadingMore && el.scrollHeight - el.scrollTop - el.clientHeight < 300 && $wire.archivedHasMore) { loadingMore = true; $wire.loadMoreArchivedCards().finally(() => loadingMore = false); }">
                @forelse ($archivedCards as $card)
                    <div class="relative flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-slate-100/70 p-3 transition hover:border-slate-200 max-sm:flex-col max-sm:items-stretch {{ $card['is_done'] ? 'card-done' : '' }}"
                         wire:key="archived-card-{{ $card['id'] }}"
                         wire:transition="transition ease-out duration-200">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold leading-snug text-[var(--kanban-ink)]">{{ $card['title'] }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">
                                <i data-lucide="layers" class="mr-1 inline size-3"></i>{{ $card['column'] }}
                                · {{ $card['archived_at'] }}
                            </p>
                            <x-card-pills :priority="$card['priority']"
                                          :type="$card['type']"
                                          :system="$card['system']"
                                          :tags="$card['tags']" />
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" class="btn btn-outline btn-sm"
                                    @click="$dispatch('card-modal-open'); $wire.$island('cardModal').openEditCard({{ $card['id'] }})">
                                <i data-lucide="eye" class="size-4"></i> {{ __('app.board.view') }}
                            </button>
                            <button type="button" class="btn btn-outline btn-sm"
                                    @click="$confirm('{{ js_quote(__('app.board.confirm_restore_card')) }}').then(ok => ok && $wire.unarchiveCard({{ $card['id'] }}))">
                                <i data-lucide="archive-restore" class="size-4"></i> {{ __('app.board.restore_card') }}
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="empty-state"
                         wire:transition="transition ease-out duration-200">
                        <div class="empty-icon">
                            <i data-lucide="{{ $archivedSearch !== '' ? 'search' : 'archive' }}" class="size-7"></i>
                        </div>
                        <h6 class="mb-1 text-base font-bold text-slate-900">
                            {{ $archivedSearch !== '' ? __('app.board.archived_no_results') : __('app.board.archived_no_cards') }}
                        </h6>
                    </div>
                @endforelse

                <div wire:loading wire:target="loadMoreArchivedCards"
                     class="flex items-center justify-center gap-2 py-2 text-xs text-slate-400">
                    <svg class="size-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    {{ __('app.board.loading') }}
                </div>
                @if (count($archivedCards) > 0 && ! $archivedHasMore)
                    <div class="py-2 text-center text-xs text-slate-300">— {{ __('app.board.archived_end_of_list') }} —</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Archived Lists Modal --}}
    <div x-data="modalScroll(['$wire.showArchivedColumnsModal'])"
         @archived-lists-open.window="showModal()"
         x-show="opening || $wire.showArchivedColumnsModal"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ __('app.board.archived_lists') }}">
        <div class="modal-backdrop"></div>

        <div class="relative flex h-[min(82vh,42rem)] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <div x-show="opening" x-cloak class="absolute inset-0 z-20 flex items-center justify-center bg-white">
                <i data-lucide="loader-circle" class="size-6 animate-spin text-slate-400"></i>
            </div>
            <div class="flex shrink-0 items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                <h5 class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                    <div class="icon-chip h-9 w-9">
                        <i data-lucide="list-tree" class="size-4.5"></i>
                    </div>
                    {{ __('app.board.archived_lists') }}
                </h5>
                <button type="button" class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}"
                        @click="finishOpening(); $wire.showArchivedColumnsModal = false; $wire.closeArchivedColumns()">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>

            <div class="modal-scroll min-h-0 flex-1 space-y-3 overflow-y-auto px-6 py-5">
                @forelse ($archivedColumns as $list)
                    <div class="flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-slate-100/70 p-3 transition hover:border-slate-200 max-sm:flex-col max-sm:items-stretch"
                         wire:key="archived-list-{{ $list['id'] }}"
                         wire:transition="transition ease-out duration-200">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold leading-snug text-[var(--kanban-ink)]">
                                @if ($list['emoji']) <span class="mr-1">{{ $list['emoji'] }}</span> @endif
                                {{ $list['name'] }}
                            </p>
                            <p class="mt-0.5 text-xs text-slate-400">
                                <i data-lucide="archive" class="mr-1 inline size-3"></i>{{ $list['archived_at'] }}
                                · {{ trans_choice('app.board.tasks_count', $list['cards_count'], ['count' => $list['cards_count']]) }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" class="btn btn-outline btn-sm"
                                    @click="$dispatch('archived-column-cards-open')" wire:click="openArchivedColumnCards({{ $list['id'] }})">
                                <i data-lucide="list-tree" class="size-4"></i> {{ __('app.board.view_tasks') }}
                            </button>
                            <button type="button" class="btn btn-outline btn-sm"
                                    @click="$confirm('{{ js_quote(__('app.board.confirm_restore_list')) }}').then(ok => ok && $wire.unarchiveColumn({{ $list['id'] }}))">
                                <i data-lucide="archive-restore" class="size-4"></i> {{ __('app.board.restore_list') }}
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="empty-state" wire:transition="transition ease-out duration-200">
                        <div class="empty-icon">
                            <i data-lucide="list-tree" class="size-7"></i>
                        </div>
                        <h6 class="mb-1 text-base font-bold text-slate-900">{{ __('app.board.archived_no_lists') }}</h6>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Archived Column Cards Modal --}}
    <div x-data="modalScroll(['$wire.showArchivedColumnCardsModal'])"
         @archived-column-cards-open.window="showModal()"
         x-show="opening || $wire.showArchivedColumnCardsModal"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ __('app.board.tasks_of_list') }}">
        <div class="modal-backdrop"></div>

        <div class="relative flex h-[min(82vh,42rem)] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <div x-show="opening" x-cloak class="absolute inset-0 z-20 flex items-center justify-center bg-white">
                <i data-lucide="loader-circle" class="size-6 animate-spin text-slate-400"></i>
            </div>
            <div class="flex shrink-0 items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                <div class="flex min-w-0 flex-1 items-center gap-2">
                    <button type="button" class="btn btn-ghost btn-sm shrink-0 px-2" aria-label="{{ __('app.board.back') }}"
                            @click="finishOpening(); $wire.showArchivedColumnCardsModal = false; $wire.closeArchivedColumnCards()">
                        <i data-lucide="arrow-left" class="size-5"></i>
                    </button>
                    <h5 class="flex min-w-0 items-center gap-2.5 text-lg font-bold text-slate-900">
                        <div class="icon-chip h-9 w-9 shrink-0">
                            <i data-lucide="layers" class="size-4.5"></i>
                        </div>
                        <span class="min-w-0">
                            <span class="block text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('app.board.tasks_of_list') }}</span>
                            <span class="block truncate text-base" x-text="$wire.archivedColumnCardsTitle"></span>
                        </span>
                    </h5>
                </div>
                <button type="button" class="btn btn-ghost btn-sm shrink-0 px-2" aria-label="{{ __('app.board.close') }}"
                        @click="finishOpening(); $wire.showArchivedColumnCardsModal = false; $wire.closeArchivedColumnCards()">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>

            <div class="modal-scroll min-h-0 flex-1 space-y-3 overflow-y-auto px-6 py-5">
                @forelse ($archivedColumnCards as $card)
                    <div class="relative flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-slate-100/70 p-3 transition hover:border-slate-200 max-sm:flex-col max-sm:items-stretch {{ $card['is_done'] ? 'card-done' : '' }}"
                         wire:key="archived-col-card-{{ $card['id'] }}"
                         wire:transition="transition ease-out duration-200">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($card['archived'])
                                    <span class="chip bg-amber-100 text-amber-700">
                                        <i data-lucide="archive" class="size-3"></i>
                                        {{ __('app.board.archived') }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm font-semibold leading-snug text-[var(--kanban-ink)]">{{ $card['title'] }}</p>
                            <x-card-pills :priority="$card['priority']"
                                          :type="$card['type']"
                                          :system="$card['system']"
                                          :tags="$card['tags']" />
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" class="btn btn-outline btn-sm"
                                    wire:click="openArchivedCardFromColumnList({{ $card['id'] }})">
                                <i data-lucide="eye" class="size-4"></i> {{ __('app.board.view') }}
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="empty-state" wire:transition="transition ease-out duration-200">
                        <div class="empty-icon">
                            <i data-lucide="layers" class="size-7"></i>
                        </div>
                        <h6 class="mb-1 text-base font-bold text-slate-900">{{ __('app.board.no_cards_in_list') }}</h6>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <div x-data="modalScroll(['$wire.showBoardEditModal'])"
         @board-edit-open.window="showModal()"
         x-show="!fechado && (opening || $wire.showBoardEditModal)"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="$wire.closeBoardEdit()"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
         aria-label="{{ __('app.dashboard.edit_board') }}">
        <div class="modal-backdrop" @click="$wire.closeBoardEdit()"></div>

        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-kanban-float"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-10"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-10">
            <form @submit.prevent="$wire.saveBoard()">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-100/60 px-6 py-4">
                    <h5 class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                        <div class="icon-chip h-9 w-9">
                            <i data-lucide="pencil" class="size-4.5"></i>
                        </div>
                        {{ __('app.dashboard.edit_board') }}
                    </h5>
                    <button type="button" @click="$wire.closeBoardEdit()"
                            class="btn btn-ghost btn-sm px-2" aria-label="{{ __('app.board.close') }}">
                        <i data-lucide="x" class="size-5"></i>
                    </button>
                </div>
                <div class="space-y-5 p-6">
                    <div>
                        <label class="label" for="editBoardName">{{ __('app.dashboard.name') }} <span class="text-red-500">*</span></label>
                        <input id="editBoardName" type="text" wire:model="editBoardName"
                               class="input @error('editBoardName') input-error @enderror" maxlength="255" required>
                        @error('editBoardName') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="editBoardDescription">{{ __('app.dashboard.description') }}</label>
                        <textarea id="editBoardDescription" wire:model="editBoardDescription"
                                  class="input min-h-24 @error('editBoardDescription') input-error @enderror" maxlength="1000"></textarea>
                        @error('editBoardDescription') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-100/60 px-6 py-4">
                    <button type="button" @click="$wire.closeBoardEdit()" class="btn btn-outline btn-sm">{{ __('app.board.cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" class="btn btn-primary btn-sm">
                        <i data-lucide="check" class="size-4"></i> {{ __('app.board.save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>


    {{-- Attachment lightbox --}}
    <div x-data
         @keydown.escape.window="$store.lightbox.open && $store.lightbox.close()"
         @keydown.right.window="if ($store.lightbox.open) $store.lightbox.next()"
         @keydown.left.window="if ($store.lightbox.open) $store.lightbox.prev()"
         @keydown.equal.window="if ($store.lightbox.open) $store.lightbox.zoomIn()"
         @keydown.minus.window="if ($store.lightbox.open) $store.lightbox.zoomOut()"
         @keydown.zero.window="if ($store.lightbox.open) $store.lightbox.resetZoom()"
         x-show="$store.lightbox.open"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[70] flex items-start justify-center overflow-y-auto p-4 pt-[8vh]" role="dialog" aria-modal="true">
        <div class="lightbox-backdrop" @click="$store.lightbox.close()"></div>

        <div class="relative flex h-full w-full flex-col items-center gap-3 p-4"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            {{-- Altura fixa: o rodapé (nome, legenda e ações) fica no mesmo lugar
                 para qualquer tipo de arquivo. --}}
            <div class="flex min-h-0 w-[88vw] max-w-[1400px] flex-1 items-center justify-center">
                <template x-if="$store.lightbox.items[$store.lightbox.index]?.kind === 'pdf'">
                    <iframe :src="$store.lightbox.items[$store.lightbox.index].url"
                            :title="$store.lightbox.items[$store.lightbox.index].name"
                            class="lightbox-media h-full w-full rounded-xl bg-white shadow-2xl"></iframe>
                </template>
                <template x-if="$store.lightbox.items[$store.lightbox.index]?.kind === 'video'">
                    <video :src="$store.lightbox.items[$store.lightbox.index].url" controls playsinline
                           class="lightbox-media max-h-full max-w-full rounded-xl bg-black shadow-2xl"></video>
                </template>
                <template x-if="$store.lightbox.items[$store.lightbox.index]?.kind === 'image'">
                    <div class="flex h-full w-full items-center justify-center overflow-hidden"
                         @wheel.prevent="$store.lightbox.zoomBy($event.deltaY < 0 ? 1.15 : 1 / 1.15, $event)"
                         @dblclick="$store.lightbox.toggleZoom($event)"
                         @dragstart.prevent
                         @mousedown="$store.lightbox.startPan($event)"
                         @mousemove="$store.lightbox.movePan($event)"
                         @mouseup="$store.lightbox.endPan()"
                         @mouseleave="$store.lightbox.endPan()"
                         :class="$store.lightbox.zoomed ? ($store.lightbox.drag ? 'cursor-grabbing' : 'cursor-grab') : 'cursor-zoom-in'">
                        <img :src="$store.lightbox.items[$store.lightbox.index].url"
                             :alt="$store.lightbox.items[$store.lightbox.index].name"
                             :style="$store.lightbox.mediaStyle()"
                             :draggable="false"
                             class="lightbox-media max-h-full max-w-full rounded-xl object-contain shadow-2xl select-none"
                             ondragstart="return false">
                    </div>
                </template>
            </div>

            <div class="flex w-full shrink-0 flex-col items-center gap-1.5">
            <p class="h-7 max-w-full truncate text-center text-lg leading-7 font-semibold text-white sm:text-xl"
               x-text="$store.lightbox.current?.name"
               :title="$store.lightbox.current?.name"></p>
            <p class="flex h-4 max-w-full items-center justify-center gap-x-2 overflow-hidden whitespace-nowrap text-center text-xs leading-4 text-white/70"
               x-show="$store.lightbox.current"
               x-cloak>
                <span x-text="$store.lightbox.current?.size"></span>
                <span x-show="$store.lightbox.current?.uploaded" class="text-white/50">&middot;</span>
                <span x-text="$store.lightbox.current?.uploaded"></span>
                <span x-show="$store.lightbox.current?.user" class="text-white/50">&middot;</span>
                <span x-text="$store.lightbox.current?.user"></span>
            </p>
            <div class="flex h-9 items-center gap-2" x-show="$store.lightbox.current" x-cloak>
                <template x-if="$store.lightbox.current?.kind === 'image'">
                    <div class="flex items-center gap-1 rounded-full bg-white/10 p-0.5">
                        <button type="button" @click="$store.lightbox.zoomOut()" :disabled="!$store.lightbox.canZoomOut"
                                class="rounded-full p-1.5 text-white/80 transition hover:bg-white/15 hover:text-white disabled:pointer-events-none disabled:opacity-35"
                                :aria-label="'{{ __('app.board.zoom_out') }}'">
                            <i data-lucide="zoom-out" class="size-4"></i>
                        </button>
                        <span class="min-w-[3.25rem] text-center text-xs font-semibold tabular-nums text-white/70"
                              x-text="Math.round($store.lightbox.zoom * 100) + '%'"></span>
                        <button type="button" @click="$store.lightbox.zoomIn()" :disabled="!$store.lightbox.canZoomIn"
                                class="rounded-full p-1.5 text-white/80 transition hover:bg-white/15 hover:text-white disabled:pointer-events-none disabled:opacity-35"
                                :aria-label="'{{ __('app.board.zoom_in') }}'">
                            <i data-lucide="zoom-in" class="size-4"></i>
                        </button>
                    </div>
                </template>
                <a :href="$store.lightbox.current?.url" target="_blank" rel="noopener"
                   class="flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-white/80 transition hover:bg-white/15 hover:text-white">
                    <i data-lucide="external-link" class="size-4"></i>
                    {{ __('app.board.open_in_new_tab') }}
                </a>
                <a :href="$store.lightbox.current?.download"
                   class="flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-white/80 transition hover:bg-white/15 hover:text-white">
                    <i data-lucide="download" class="size-4"></i>
                    {{ __('app.board.download') }}
                </a>
            </div>
            </div>
        </div>

        <button type="button"
                x-show="$store.lightbox.open && $store.lightbox.items.length > 1"
                x-cloak
                @click="$store.lightbox.prev()"
                class="absolute left-4 top-1/2 z-10 -translate-y-1/2 rounded-full bg-white/10 p-2.5 text-white/80 transition hover:bg-white/20 hover:text-white"
                aria-label="{{ __('app.board.previous') }}">
            <i data-lucide="chevron-left" class="size-5"></i>
        </button>
        <button type="button"
                x-show="$store.lightbox.open && $store.lightbox.items.length > 1"
                x-cloak
                @click="$store.lightbox.next()"
                class="absolute right-4 top-1/2 z-10 -translate-y-1/2 rounded-full bg-white/10 p-2.5 text-white/80 transition hover:bg-white/20 hover:text-white"
                aria-label="{{ __('app.board.next') }}">
            <i data-lucide="chevron-right" class="size-5"></i>
        </button>
        <button type="button"
                @click="$store.lightbox.close()"
                class="absolute right-4 top-4 z-10 rounded-full bg-white/10 p-2 text-white/80 transition hover:bg-white/20 hover:text-white"
                :aria-label="'{{ __('app.board.close') }}'">
            <i data-lucide="x" class="size-5"></i>
        </button>
        </div>
    </div>
