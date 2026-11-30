@props([
    'model' => null,
    'value' => null,
    'overdue' => false,
    'disabled' => false,
])

@php
    $locale = str_starts_with(config('app.locale', 'pt_BR'), 'pt') ? 'pt' : 'en';
    $pickerId = $attributes->get('id') ?? 'picker-'.$model;
    $hasError = $errors->has($model);
    $pickerClass = 'input w-full cursor-pointer pl-9'.($hasError ? ' input-error' : '');
    $pickerLabels = [
        'today' => __('app.board.date_today'),
        'prevMonth' => __('app.board.date_prev_month'),
        'nextMonth' => __('app.board.date_next_month'),
        'clear' => __('app.board.clear_date'),
        'pick' => __('app.board.due_date'),
        'placeholder' => $locale === 'pt' ? 'dd/mm/aaaa' : 'mm/dd/yyyy',
    ];
@endphp

<div class="relative"
     x-data="datePicker({ model: @js($model), value: @js($value), locale: @js($locale), labels: @js($pickerLabels), overdue: {{ $overdue ? 'true' : 'false' }} })"
     @click.outside="close(false)">
    <i data-lucide="calendar"
       class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2"
       :class="isOverdue() ? 'text-red-500' : 'text-slate-400'"></i>
    <input type="text" readonly x-ref="trigger" :id="@js($pickerId)"
           {{ $disabled ? 'disabled' : '' }}
           @click="toggle()"
           @keydown.enter.prevent="openPanel()"
           @keydown.arrow-down.prevent="openPanel()"
           :value="displayValue"
           :placeholder="placeholderLabel"
           :class="[
               'input w-full cursor-pointer pl-9',
               isOverdue() ? 'text-red-600' : '',
               {{ $hasError ? "'input-error'" : "''" }},
           ]">
    @unless ($disabled)
        <button type="button" class="clear-field-btn" x-show="value"
                :aria-label="clearLabel" :title="clearLabel" @click="clear()">
            <i data-lucide="x" class="size-3.5"></i>
        </button>
    @endunless

    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         x-ref="panel" role="dialog" :aria-label="ariaLabel"
         class="rounded-2xl border border-slate-200 bg-white p-3 shadow-kanban-float"
         style="position: fixed; z-index: 70;">
        <div class="mb-2 flex items-center justify-between gap-2">
            <button type="button" @click="prevMonth()" :aria-label="prevMonthLabel"
                    class="flex size-7 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="chevron-left" class="size-4"></i>
            </button>
            <div class="text-sm font-bold text-slate-900" x-text="viewLabel"></div>
            <button type="button" @click="nextMonth()" :aria-label="nextMonthLabel"
                    class="flex size-7 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="chevron-right" class="size-4"></i>
            </button>
        </div>

        <div class="grid grid-cols-7">
            <template x-for="(w, i) in weekdays" :key="i">
                <div class="pb-1 pt-0.5 text-center text-[0.65rem] font-bold uppercase tracking-wider text-slate-400" x-text="w"></div>
            </template>
        </div>
        <div class="grid grid-cols-7 gap-0.5">
            <template x-for="(cell, i) in cells" :key="cell ? cell.iso : 'blank-' + i">
                {{-- x-for aceita um unico elemento: os dois x-if ficam dentro de um
                     wrapper "contents" (sem caixa) para que o dia vazio ainda ocupe
                     a celula do grid e o dia 1 caia na coluna certa. --}}
                <div class="contents">
                    <template x-if="cell">
                        <button type="button"
                                @click="select(cell.iso)"
                                class="flex h-8 w-8 items-center justify-center rounded-lg text-sm font-medium transition"
                                :class="cell.iso === value
                                    ? 'bg-kanban-primary text-white shadow-sm'
                                    : cell.today
                                        ? 'text-kanban-primary ring-1 ring-inset ring-kanban-primary/60 hover:bg-kanban-primary/10'
                                        : 'text-slate-700 hover:bg-slate-100'"
                                x-text="cell.day"></button>
                    </template>
                    <template x-if="!cell">
                        <span class="block h-8 w-8"></span>
                    </template>
                </div>
            </template>
        </div>

        <div class="mt-2 flex items-center justify-end gap-1 border-t border-slate-100 pt-2">
            <button type="button" @click="today()"
                    class="btn btn-ghost btn-sm px-2.5 py-1">
                <i data-lucide="calendar-check" class="size-3.5"></i>
                <span x-text="todayLabel"></span>
            </button>
        </div>
    </div>
</div>