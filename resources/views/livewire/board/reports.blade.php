<div class="mx-auto w-full max-w-4xl">
    <div class="mb-6 flex w-screen flex-wrap items-start justify-between gap-3 px-4 sm:px-6 ml-[calc(50%-50vw)]">
        <div class="min-w-0">
            <div class="mb-1 flex items-center gap-2">
                <a href="{{ route('boards.show', $board) }}" class="back-link" aria-label="{{ __('app.board.back_to_boards') }}">
                    <i data-lucide="arrow-left" class="size-4"></i>
                </a>
                <div class="min-w-0">
                    <h4 class="text-2xl font-bold text-slate-900">{{ __('app.reports.title') }}</h4>
                    <p class="mt-1 text-sm text-slate-500">{{ __('app.reports.subtitle', ['name' => $board->name]) }}</p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('boards.reports.csv', ['board' => $board, 'periodo' => $period, 'de' => $from, 'ate' => $to, 'status' => $status]) }}"
               class="btn btn-outline btn-sm" wire:ignore>
                <i data-lucide="file-down" class="size-4"></i> CSV
            </a>
            <a href="{{ route('boards.reports.pdf', ['board' => $board, 'periodo' => $period, 'de' => $from, 'ate' => $to, 'status' => $status]) }}"
               class="btn btn-outline btn-sm" wire:ignore>
                <i data-lucide="file-text" class="size-4"></i> PDF
            </a>
            <x-board-settings-menu :board="$board" />
        </div>
    </div>

    {{-- Filtros --}}
    <div class="card mb-4">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="flex items-center gap-1 rounded-xl bg-slate-100 p-1">
                @foreach (['semana' => 'period_week', 'mes' => 'period_month', 'todos' => 'period_all'] as $key => $label)
                    <button type="button" wire:click="setPeriod('{{ $key }}')"
                            class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $period === $key && blank($from) && blank($to) ? 'bg-white text-kanban-primary shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                        {{ __('app.reports.'.$label) }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="w-40">
                    <x-date-picker model="from" :value="$from" />
                </div>
                <div class="w-40">
                    <x-date-picker model="to" :value="$to" />
                </div>
                <div class="w-40">
                    <x-select wire:model.live="status"
                              :options="[
                                  ['value' => 'todos', 'label' => __('app.reports.status_all')],
                                  ['value' => 'abertas', 'label' => __('app.reports.status_open')],
                                  ['value' => 'concluidas', 'label' => __('app.reports.status_done')],
                              ]" />
                </div>
            </div>
        </div>
    </div>

    {{-- KPIs --}}
    @php $s = $this->summary; @endphp
    <div class="card mb-4 flex flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3 text-sm">
        <span class="inline-flex items-center gap-1.5 text-slate-600">
            <i data-lucide="layout-list" class="size-4 text-slate-400"></i>
            <b class="font-bold text-slate-900">{{ $s['total'] }}</b> {{ __('app.reports.kpi_total') }}
        </span>
        <span class="inline-flex items-center gap-1.5 text-slate-600">
            <i data-lucide="circle-check-big" class="size-4 text-emerald-500"></i>
            <b class="font-bold text-slate-900">{{ $s['done'] }}</b> {{ __('app.reports.kpi_done') }}
        </span>
        <span class="inline-flex items-center gap-1.5 text-slate-600">
            <i data-lucide="circle-dot" class="size-4 text-sky-500"></i>
            <b class="font-bold text-slate-900">{{ $s['open'] }}</b> {{ __('app.reports.kpi_open') }}
        </span>
        <span class="inline-flex items-center gap-1.5 text-slate-600">
            <i data-lucide="trending-up" class="size-4 text-kanban-primary"></i>
            <b class="font-bold text-slate-900">{{ $s['rate'] }}%</b> {{ __('app.reports.kpi_rate') }}
        </span>
        <span class="inline-flex items-center gap-1.5 text-slate-600">
            <i data-lucide="alarm-clock" class="size-4 text-red-500"></i>
            <b class="font-bold text-slate-900">{{ $s['overdue'] }}</b> {{ __('app.reports.kpi_overdue') }}
        </span>
        <span class="inline-flex items-center gap-1.5 text-slate-600">
            <i data-lucide="archive" class="size-4 text-slate-400"></i>
            <b class="font-bold text-slate-900">{{ $s['archived'] }}</b> {{ __('app.reports.kpi_archived') }}
        </span>
    </div>

    {{-- Metricas de tempo --}}
    @php $t = $this->timings; @endphp
    <div class="card mb-4">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
            <div class="icon-chip h-7 w-7">
                <i data-lucide="hourglass" class="size-3.5"></i>
            </div>
            <div>
                <h6 class="font-bold text-slate-900">{{ __('app.reports.timings_title') }}</h6>
                <p class="text-xs text-slate-500">{{ __('app.reports.timings_hint') }}</p>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-4 px-4 py-4 sm:grid-cols-4">
            <div>
                <p class="text-xs text-slate-500">{{ __('app.reports.lead_avg') }}</p>
                <p class="text-lg font-bold text-slate-900">
                    {{ $t['lead_avg'] !== null ? $t['lead_avg'].' '.__('app.reports.days') : '—' }}
                </p>
                <p class="text-xs text-slate-400">{{ trans_choice('app.reports.based_on', $t['lead_count'], ['count' => $t['lead_count']]) }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-500">{{ __('app.reports.on_time') }}</p>
                <p class="text-lg font-bold text-emerald-600">{{ $t['on_time'] }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-500">{{ __('app.reports.late') }}</p>
                <p class="text-lg font-bold text-red-500">{{ $t['late'] }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-500">{{ __('app.reports.pending_avg') }}</p>
                <p class="text-lg font-bold text-slate-900">
                    {{ $t['pending_days_avg'] !== null ? $t['pending_days_avg'].' '.__('app.reports.days') : '—' }}
                </p>
                <p class="text-xs text-slate-400">{{ __('app.reports.pending_hint') }}</p>
            </div>
        </div>
    </div>

    {{-- Por pessoa --}}
    <div class="card mb-4">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
            <div class="icon-chip h-7 w-7">
                <i data-lucide="users" class="size-3.5"></i>
            </div>
            <h6 class="font-bold text-slate-900">{{ __('app.reports.by_member') }}</h6>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($byMember as $row)
                <div class="flex flex-wrap items-center gap-3 px-4 py-3" wire:key="user-{{ $row->id }}">
                    <a href="{{ route('users.show', $row->id) }}"
                       class="min-w-0 flex-1 truncate text-sm font-medium text-slate-700 hover:text-kanban-primary">
                        {{ $row->name }}
                    </a>
                    <span class="card-meta-pill" title="{{ __('app.reports.kpi_developed') }}">
                        <i data-lucide="wrench" class="size-3"></i> {{ $row->developed_done }}
                    </span>
                    <span class="card-meta-pill" title="{{ __('app.reports.kpi_tested') }}">
                        <i data-lucide="flask-conical" class="size-3"></i> {{ $row->tested_done }}
                    </span>
                </div>
            @empty
                <p class="px-4 py-6 text-center text-sm text-slate-400">{{ __('app.reports.empty') }}</p>
            @endforelse
        </div>
    </div>

    {{-- Distribuicoes --}}
    @foreach (['priority' => 'dist_priority', 'type' => 'dist_type', 'system' => 'dist_system', 'tag' => 'dist_tag'] as $dimension => $label)
        @php $rows = $distributions[$dimension]; @endphp
        @if ($rows->isNotEmpty())
            <div class="card mb-4">
                <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
                    <div class="icon-chip h-7 w-7">
                        <i data-lucide="chart-pie" class="size-3.5"></i>
                    </div>
                    <h6 class="font-bold text-slate-900">{{ __('app.reports.'.$label) }}</h6>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($rows as $row)
                        <div class="flex items-center gap-3 px-4 py-2.5">
                            <span class="min-w-0 flex-1 truncate text-sm text-slate-700">{{ $row->name }}</span>
                            <span class="card-meta-pill">{{ $row->total }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach

    {{-- Cartoes --}}
    <div class="card">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
            <div class="icon-chip h-7 w-7">
                <i data-lucide="list" class="size-3.5"></i>
            </div>
            <h6 class="font-bold text-slate-900">{{ __('app.reports.cards_title') }}</h6>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($this->cards as $card)
                <div class="flex flex-wrap items-center gap-3 px-4 py-3" wire:key="card-{{ $card->id }}">
                    <a href="{{ route('boards.cards.show', [$board, $card]) }}"
                       class="min-w-0 flex-1 truncate text-sm font-medium text-slate-700 hover:text-kanban-primary">
                        {{ $card->title }}
                    </a>
                    <span class="text-xs text-slate-400">{{ $card->column?->name }}</span>
                    @if ($card->is_done)
                        <span class="card-meta-pill text-emerald-600" title="{{ __('app.reports.kpi_done') }}">
                            <i data-lucide="circle-check-big" class="size-3"></i>
                        </span>
                    @endif
                    @if ($card->due_date !== null && ! $card->is_done && $card->due_date->lt(today()))
                        <span class="card-meta-pill text-red-500" title="{{ __('app.reports.kpi_overdue') }}">
                            <i data-lucide="alarm-clock" class="size-3"></i>
                        </span>
                    @endif
                </div>
            @empty
                <p class="px-4 py-6 text-center text-sm text-slate-400">{{ __('app.reports.empty') }}</p>
            @endforelse
        </div>

        @if ($this->cards->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">
                {{ $this->cards->links() }}
            </div>
        @endif
    </div>
</div>
