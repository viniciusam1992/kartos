<div class="mx-auto w-full max-w-3xl">
    <div class="mb-4 flex w-screen flex-wrap items-start justify-between gap-3 px-4 sm:px-6 ml-[calc(50%-50vw)]">
        <div class="min-w-0">
            <div class="mb-1 flex items-center gap-2">
                <button type="button" class="back-link" aria-label="{{ __('app.user_activity.back') }}"
                        x-on:click="window.history.back()">
                    <i data-lucide="arrow-left" class="size-4"></i>
                </button>
                <div class="min-w-0">
                    <h4 class="text-2xl font-bold text-slate-900">{{ __('app.user_activity.title') }}</h4>
                </div>
            </div>
        </div>
    </div>

    {{-- Cabeçalho --}}
    <div class="card mb-4">
        <div class="flex flex-wrap items-center gap-4 p-4">
            <x-avatar :user="$user" size="h-14! w-14!" text-size="text-base!" class="shadow-sm!" />

            <div class="min-w-0 flex-1">
                <h4 class="truncate text-lg font-bold text-slate-900">{{ $user->name }}</h4>
                <p class="truncate text-sm text-slate-500">
                    {{ $user->email }}
                    @if ($user->created_at)
                        <span class="text-slate-300">·</span> {{ $user->created_at->format('d/m/Y') }}
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-slate-100 px-4 py-3 text-sm">
            <span class="inline-flex items-center gap-1.5 text-slate-600">
                <i data-lucide="wrench" class="size-4 text-kanban-primary"></i>
                <b class="font-bold text-slate-900">{{ $this->stats['developed_total'] }}</b>
                {{ __('app.user_activity.tab_developed') }}
            </span>
            <span class="inline-flex items-center gap-1.5 text-slate-600">
                <i data-lucide="flask-conical" class="size-4 text-violet-500"></i>
                <b class="font-bold text-slate-900">{{ $this->stats['tested_total'] }}</b>
                {{ __('app.user_activity.tab_tested') }}
            </span>
            <span class="inline-flex items-center gap-1.5 text-slate-600">
                <i data-lucide="circle-check-big" class="size-4 text-emerald-500"></i>
                <b class="font-bold text-slate-900">{{ $this->stats['developed_rate'] }}%</b>
                {{ __('app.user_activity.kpi_done_rate') }}
            </span>
            <span class="inline-flex items-center gap-1.5 text-slate-600">
                <i data-lucide="layout-grid" class="size-4 text-slate-400"></i>
                <b class="font-bold text-slate-900">{{ $this->byBoard->count() }}</b>
                {{ __('app.user_activity.kpi_boards') }}
            </span>
        </div>
    </div>

    {{-- Gráfico de linha: quantitativo por semana (padrão) ou por mês --}}
    <div class="card mb-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5">
            <div class="flex items-center gap-2">
                <div class="icon-chip h-7 w-7">
                    <i data-lucide="line-chart" class="size-3.5"></i>
                </div>
                <div>
                    <h6 class="font-bold text-slate-900">{{ __('app.user_activity.chart_title') }}</h6>
                    <p class="text-xs text-slate-500">{{ __('app.user_activity.chart_hint') }}</p>
                </div>
            </div>

            <div class="flex items-center gap-1 rounded-xl bg-slate-100 p-1">
                <button type="button" wire:click="setPeriod('semana')"
                        class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $period === 'semana' ? 'bg-white text-kanban-primary shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    {{ __('app.user_activity.period_week') }}
                </button>
                <button type="button" wire:click="setPeriod('mes')"
                        class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $period === 'mes' ? 'bg-white text-kanban-primary shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    {{ __('app.user_activity.period_month') }}
                </button>
            </div>
        </div>

        @php
            $chart = $this->chart;
            $W = 760;
            $H = 230;
            $padL = 36;
            $padR = 14;
            $padT = 16;
            $padB = 30;
            $plotW = $W - $padL - $padR;
            $plotH = $H - $padT - $padB;
            $n = count($chart['labels']);
            $dataMax = max(1, max(array_merge($chart['developed'], $chart['tested'])));
            $rawStep = max(1, (int) ceil($dataMax / 4));
            $step = collect([1, 2, 5, 10, 20, 25, 50, 100])->first(fn ($n) => $n >= $rawStep) ?? $rawStep;
            $max = $step * 4;
            $x = fn (int $i) => $n > 1 ? $padL + ($i * $plotW) / ($n - 1) : $padL + $plotW / 2;
            $y = fn (int $v) => $padT + $plotH - ($v / $max) * $plotH;
            $points = fn (array $values) => collect($values)
                ->map(fn (int $v, int $i) => round($x($i), 1).','.round($y($v), 1))
                ->implode(' ');
            $gridValues = collect(range(0, 4))->map(fn (int $i) => $i * $step);
        @endphp

        <div class="px-4 py-4">
            <div class="overflow-x-auto">
                <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-[230px] w-full min-w-[520px]" role="img"
                     aria-label="{{ __('app.user_activity.chart_title') }}">
                    {{-- Grade + eixo Y --}}
                    @foreach ($gridValues as $gv)
                        <line x1="{{ $padL }}" y1="{{ round($y($gv), 1) }}" x2="{{ $W - $padR }}" y2="{{ round($y($gv), 1) }}"
                              stroke="#e2e8f0" stroke-width="1" stroke-dasharray="3 3"/>
                        <text x="{{ $padL - 8 }}" y="{{ round($y($gv) + 4, 1) }}" text-anchor="end"
                              class="fill-slate-400 text-[10px]">{{ $gv }}</text>
                    @endforeach

                    {{-- Eixo X --}}
                    @foreach ($chart['labels'] as $i => $label)
                        <text x="{{ round($x($i), 1) }}" y="{{ $H - 8 }}" text-anchor="middle"
                              class="fill-slate-400 text-[10px]">{{ $label }}</text>
                    @endforeach

                    {{-- Série "que fez" --}}
                    <polyline points="{{ $points($chart['developed']) }}" fill="none"
                              stroke="#3badbc" stroke-width="{{ $tab === 'feitas' ? 2.5 : 1.5 }}"
                              stroke-linecap="round" stroke-linejoin="round"
                              opacity="{{ $tab === 'feitas' ? 1 : 0.45 }}"/>

                    {{-- Série "que testou" --}}
                    <polyline points="{{ $points($chart['tested']) }}" fill="none"
                              stroke="#8b5cf6" stroke-width="{{ $tab === 'testadas' ? 2.5 : 1.5 }}"
                              stroke-linecap="round" stroke-linejoin="round"
                              stroke-dasharray="{{ $tab === 'testadas' ? 'none' : '5 4' }}"
                              opacity="{{ $tab === 'testadas' ? 1 : 0.45 }}"/>

                    {{-- Pontos com tooltip nativo --}}
                    @foreach ($chart['developed'] as $i => $v)
                        <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($v), 1) }}" r="3.5" fill="#3badbc"
                                stroke="#fff" stroke-width="1.5" opacity="{{ $tab === 'feitas' ? 1 : 0.55 }}">
                            <title>{{ $chart['tips'][$i] }} · {{ __('app.user_activity.tab_developed') }}: {{ $v }}</title>
                        </circle>
                    @endforeach
                    @foreach ($chart['tested'] as $i => $v)
                        <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($v), 1) }}" r="3.5" fill="#8b5cf6"
                                stroke="#fff" stroke-width="1.5" opacity="{{ $tab === 'testadas' ? 1 : 0.55 }}">
                            <title>{{ $chart['tips'][$i] }} · {{ __('app.user_activity.tab_tested') }}: {{ $v }}</title>
                        </circle>
                    @endforeach
                </svg>
            </div>

            <div class="mt-2 flex flex-wrap items-center gap-4">
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600">
                    <span class="h-0.5 w-4 rounded-full bg-kanban-primary"></span>
                    {{ __('app.user_activity.tab_developed') }}
                    <span class="text-slate-400">({{ array_sum($chart['developed']) }})</span>
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600">
                    <span class="h-0.5 w-4 rounded-full bg-violet-500"></span>
                    {{ __('app.user_activity.tab_tested') }}
                    <span class="text-slate-400">({{ array_sum($chart['tested']) }})</span>
                </span>
                @if (array_sum($chart['total']) === 0)
                    <span class="ml-auto text-xs text-slate-400">{{ __('app.user_activity.chart_empty') }}</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Quantitativo por quadro --}}
    @if ($this->byBoard->isNotEmpty())
        <div class="card mb-4">
            <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5">
                <div class="icon-chip h-7 w-7">
                    <i data-lucide="bar-chart-3" class="size-3.5"></i>
                </div>
                <h6 class="font-bold text-slate-900">{{ __('app.user_activity.by_board') }}</h6>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($this->byBoard as $row)
                    <div class="flex flex-wrap items-center gap-3 px-4 py-3" wire:key="board-{{ $row->id }}">
                        <a href="{{ route('boards.show', $row->id) }}"
                           class="min-w-0 flex-1 truncate text-sm font-medium text-slate-700 hover:text-kanban-primary">
                            {{ $row->name }}
                        </a>
                        <span class="card-meta-pill" title="{{ __('app.user_activity.kpi_developed') }}">
                            <i data-lucide="wrench" class="size-3"></i> {{ $row->developed }}
                        </span>
                        <span class="card-meta-pill" title="{{ __('app.user_activity.kpi_tested') }}">
                            <i data-lucide="flask-conical" class="size-3"></i> {{ $row->tested }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Tabs + filtros --}}
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
            <div class="flex items-center gap-1 rounded-xl bg-slate-100 p-1">
                <button type="button" wire:click="setTab('feitas')"
                        class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $tab === 'feitas' ? 'bg-white text-kanban-primary shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    <i data-lucide="wrench" class="size-4"></i>
                    {{ __('app.user_activity.tab_developed') }}
                    <span class="rounded-full px-1.5 text-xs {{ $tab === 'feitas' ? 'bg-kanban-primary-light text-kanban-primary' : 'bg-slate-200/70 text-slate-500' }}">{{ $this->stats['developed_total'] }}</span>
                </button>
                <button type="button" wire:click="setTab('testadas')"
                        class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $tab === 'testadas' ? 'bg-white text-kanban-primary shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    <i data-lucide="flask-conical" class="size-4"></i>
                    {{ __('app.user_activity.tab_tested') }}
                    <span class="rounded-full px-1.5 text-xs {{ $tab === 'testadas' ? 'bg-kanban-primary-light text-kanban-primary' : 'bg-slate-200/70 text-slate-500' }}">{{ $this->stats['tested_total'] }}</span>
                </button>
            </div>

            <div class="flex w-full flex-wrap items-center gap-2">
                <div class="relative min-w-[160px] flex-1">
                    <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" wire:model.live.debounce.300ms="search"
                           placeholder="{{ __('app.user_activity.search') }}"
                           aria-label="{{ __('app.user_activity.search') }}"
                           class="input w-full pl-9">
                </div>

                <div class="w-40">
                    <x-select wire:model.live="status"
                              :options="[
                                  ['value' => 'todas', 'label' => __('app.user_activity.status_all')],
                                  ['value' => 'abertas', 'label' => __('app.user_activity.status_open')],
                                  ['value' => 'concluidas', 'label' => __('app.user_activity.status_done')],
                              ]" />
                </div>

                <div class="w-44">
                    <x-select wire:model.live="board"
                              :none="true"
                              :none-label="__('app.user_activity.board_all')"
                              :options="collect($this->byBoard)->map(fn ($row) => [
                                  'value' => (string) $row->id,
                                  'label' => $row->name,
                              ])->all()" />
                </div>
            </div>
        </div>

        @php $cards = $this->cards; @endphp

        @if ($cards->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">
                    <i data-lucide="inbox" class="size-7"></i>
                </div>
                <h5 class="mb-1.5 text-lg font-bold text-slate-900">
                    {{ $tab === 'testadas' ? __('app.user_activity.no_tested') : __('app.user_activity.no_developed') }}
                </h5>
                <p class="mb-0 text-sm text-slate-500">{{ __('app.user_activity.no_cards_hint') }}</p>
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($cards as $card)
                    <li wire:key="card-{{ $card->id }}">
                        <a href="{{ route('boards.cards.show', [$card->column->board_id, $card->id]) }}"
                           class="relative flex flex-wrap items-center gap-3 px-4 py-3 transition hover:bg-slate-100 {{ $card->is_done ? 'card-done' : '' }}">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="truncate text-sm font-semibold text-slate-900">{{ $card->title }}</span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="card-meta-pill">
                                        <i data-lucide="columns-3" class="size-3"></i>
                                        {{ $card->column->board->name }} · {{ $card->column->name }}
                                    </span>
                                    @if ($card->type)
                                        <span class="tag-chip tag-chip-sm" style="--tag-color: {{ $card->type->color }};">
                                            @if ($card->type->emoji) <span>{{ $card->type->emoji }}</span> @endif
                                            {{ $card->type->name }}
                                        </span>
                                    @endif
                                    @if ($card->priority)
                                        <span class="priority-chip priority-chip-sm" style="--priority-color: {{ $card->priority->color }};">
                                            <i data-lucide="flag" class="size-3"></i> {{ $card->priority->name }}
                                        </span>
                                    @endif
                                    @if ($card->due_date)
                                        <span @class(['date-pill', 'date-pill-late' => $card->due_date->lt(today()) && ! $card->is_done])>
                                            <i data-lucide="calendar" class="size-3"></i>
                                            {{ $card->due_date->format('d/m/Y') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <i data-lucide="chevron-right" class="size-4 shrink-0 text-slate-300"></i>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($cards->hasPages())
                <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                    <span class="text-xs text-slate-500">
                        {{ __('app.user_activity.showing', [
                            'from' => $cards->firstItem(),
                            'to' => $cards->lastItem(),
                            'total' => $cards->total(),
                        ]) }}
                    </span>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="previousPage" @disabled($cards->onFirstPage()) class="btn btn-outline btn-sm">
                            <i data-lucide="chevron-left" class="size-4"></i>
                        </button>
                        <span class="text-xs font-medium text-slate-600">{{ $cards->currentPage() }}/{{ $cards->lastPage() }}</span>
                        <button type="button" wire:click="nextPage" @disabled(! $cards->hasMorePages()) class="btn btn-outline btn-sm">
                            <i data-lucide="chevron-right" class="size-4"></i>
                        </button>
                    </div>
                </div>
            @endif
        @endif
    </div>
</div>
