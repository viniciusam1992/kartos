{{-- Ações do rodapé: menu no celular, linha de botões a partir de sm. --}}
<div class="relative"
     x-data="{ open: false, mobile: !window.matchMedia('(min-width: 640px)').matches }"
     @resize.window="mobile = !window.matchMedia('(min-width: 640px)').matches"
     @click.outside="open = false">
    <button type="button"
            class="btn btn-sm btn-ghost px-2 sm:hidden"
            @click="open = !open"
            aria-haspopup="menu"
            :aria-expanded="open.toString()">
        <i data-lucide="ellipsis" class="size-4"></i>
        <span>{{ __('app.board.actions_btn') }}</span>
    </button>
    <div x-show="open || !mobile"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
         @click="open = false"
         class="absolute bottom-full left-0 z-20 mb-2 flex w-56 origin-bottom flex-col gap-1 rounded-xl border border-slate-200 bg-white p-1.5 shadow-kanban-float dark:!bg-[#0e1726] max-sm:[&>button]:w-full max-sm:[&>button]:justify-start sm:static sm:z-auto sm:mb-0 sm:w-auto sm:flex-row sm:items-center sm:gap-2 sm:rounded-none sm:border-0 sm:bg-transparent sm:p-0 sm:shadow-none sm:dark:!bg-transparent">
        {{ $slot }}
    </div>
</div>
