<div class="fixed bottom-0 right-0 z-[2100] flex flex-col items-end gap-2 p-4"
     x-data="toasts"
     x-on:toast.window="showToast($event.detail.type ?? 'success', $event.detail.message)">
    <template x-for="t in items" :key="t.id">
        <div class="kanban-toast flex items-center gap-2 px-4 py-3 text-white shadow-lg transition-all duration-200 ease-out"
             :class="{
                 'bg-emerald-600': t.type === 'success',
                 'bg-red-500': t.type === 'error',
                 'bg-amber-500': t.type === 'warning',
                 'bg-slate-600': !['success', 'error', 'warning'].includes(t.type),
                 'opacity-0 translate-x-6': t.entering || t.leaving,
                 'opacity-100 translate-x-0': !t.entering && !t.leaving
             }"
             role="alert" aria-live="assertive" aria-atomic="true">
            <i data-lucide="circle-check" class="size-4.5 shrink-0" x-show="t.type === 'success'"></i>
            <i data-lucide="circle-alert" class="size-4.5 shrink-0" x-show="t.type !== 'success'"></i>
            <span class="flex-1" x-text="t.message"></span>
            <button type="button" class="ml-1 rounded-md p-1 text-white/70 transition hover:bg-white/15 hover:text-white"
                    aria-label="Close" @click="dismiss(t.id)">
                <i data-lucide="x" class="size-4"></i>
            </button>
        </div>
    </template>
</div>
