<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('app.reports.title') }} — {{ $board->name }}</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #1e293b; }
        h1 { font-size: 20px; margin: 0 0 2px; }
        h2 { font-size: 14px; margin: 20px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        .muted { color: #64748b; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { text-align: left; padding: 4px 6px; border-bottom: 1px solid #e2e8f0; }
        th { color: #475569; font-size: 11px; }
        .kpis td { border: 0; padding: 2px 10px 2px 0; }
        .kpis .v { font-weight: bold; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>{{ __('app.reports.title') }}</h1>
    <p class="muted">
        {{ $board->name }} ·
        {{ __('app.reports.generated_at', ['date' => $generatedAt->format('d/m/Y H:i')]) }}
    </p>

    <h2>{{ __('app.reports.kpis_title') }}</h2>
    <table class="kpis">
        <tr>
            <td>{{ __('app.reports.kpi_total') }}: <span class="v">{{ $summary['total'] }}</span></td>
            <td>{{ __('app.reports.kpi_done') }}: <span class="v">{{ $summary['done'] }}</span></td>
            <td>{{ __('app.reports.kpi_open') }}: <span class="v">{{ $summary['open'] }}</span></td>
            <td>{{ __('app.reports.kpi_rate') }}: <span class="v">{{ $summary['rate'] }}%</span></td>
            <td>{{ __('app.reports.kpi_overdue') }}: <span class="v">{{ $summary['overdue'] }}</span></td>
            <td>{{ __('app.reports.kpi_archived') }}: <span class="v">{{ $summary['archived'] }}</span></td>
        </tr>
    </table>

    <h2>{{ __('app.reports.timings_title') }}</h2>
    <table class="kpis">
        <tr>
            <td>{{ __('app.reports.lead_avg') }}: <span class="v">{{ $timings['lead_avg'] !== null ? $timings['lead_avg'].' '.__('app.reports.days') : '—' }}</span></td>
            <td>{{ __('app.reports.on_time') }}: <span class="v">{{ $timings['on_time'] }}</span></td>
            <td>{{ __('app.reports.late') }}: <span class="v">{{ $timings['late'] }}</span></td>
            <td>{{ __('app.reports.pending_avg') }}: <span class="v">{{ $timings['pending_days_avg'] !== null ? $timings['pending_days_avg'].' '.__('app.reports.days') : '—' }}</span></td>
        </tr>
    </table>

    <h2>{{ __('app.reports.by_member') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('app.reports.member') }}</th>
                <th class="right">{{ __('app.reports.kpi_developed') }}</th>
                <th class="right">{{ __('app.reports.kpi_tested') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($byMember as $row)
                <tr>
                    <td>{{ $row->name }}</td>
                    <td class="right">{{ $row->developed_done }}</td>
                    <td class="right">{{ $row->tested_done }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @foreach (['priority', 'type', 'system', 'tag'] as $dimension)
        @if ($distributions[$dimension]->isNotEmpty())
            <h2>{{ __('app.reports.dist_'.$dimension) }}</h2>
            <table>
                <tbody>
                    @foreach ($distributions[$dimension] as $row)
                        <tr>
                            <td>{{ $row->name }}</td>
                            <td class="right">{{ $row->total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach
</body>
</html>
