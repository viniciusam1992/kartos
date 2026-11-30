<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Reports\BoardReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BoardReportExportController extends Controller
{
    public function csv(Request $request, Board $board): StreamedResponse
    {
        Gate::authorize('viewReports', $board);

        $report = $this->report($request, $board);

        return response()->streamDownload(function () use ($report, $board) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $summary = $report->summary();
            $this->csvRow($out, [__('app.reports.title'), $board->name]);
            $this->csvRow($out, [__('app.reports.kpi_total'), $summary['total']]);
            $this->csvRow($out, [__('app.reports.kpi_done'), $summary['done']]);
            $this->csvRow($out, [__('app.reports.kpi_open'), $summary['open']]);
            $this->csvRow($out, [__('app.reports.kpi_rate'), $summary['rate'].'%']);
            $this->csvRow($out, [__('app.reports.kpi_overdue'), $summary['overdue']]);
            $this->csvRow($out, [__('app.reports.kpi_archived'), $summary['archived']]);

            $timings = $report->timings();
            $this->csvRow($out, [__('app.reports.lead_avg'), $timings['lead_avg'] ?? '']);
            $this->csvRow($out, [__('app.reports.on_time'), $timings['on_time']]);
            $this->csvRow($out, [__('app.reports.late'), $timings['late']]);

            $this->csvRow($out, []);
            $this->csvRow($out, [__('app.reports.by_member'), __('app.reports.kpi_developed'), __('app.reports.kpi_tested')]);
            foreach ($report->byMember() as $row) {
                $this->csvRow($out, [$row->name, $row->developed_done, $row->tested_done]);
            }

            foreach (['priority', 'type', 'system', 'tag'] as $dimension) {
                $rows = $report->distribution($dimension);

                if ($rows->isEmpty()) {
                    continue;
                }

                $this->csvRow($out, []);
                $this->csvRow($out, [__('app.reports.dist_'.$dimension), __('app.reports.kpi_total')]);
                foreach ($rows as $row) {
                    $this->csvRow($out, [$row->name, $row->total]);
                }
            }

            fclose($out);
        }, 'relatorio-'.$board->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request, Board $board): Response
    {
        Gate::authorize('viewReports', $board);

        $report = $this->report($request, $board);

        return Pdf::loadView('reports.board-pdf', [
            'board' => $board,
            'summary' => $report->summary(),
            'timings' => $report->timings(),
            'byMember' => $report->byMember(),
            'distributions' => collect(['priority', 'type', 'system', 'tag'])
                ->mapWithKeys(fn (string $dimension) => [$dimension => $report->distribution($dimension)]),
            'generatedAt' => now(),
        ])->download('relatorio-'.$board->id.'.pdf');
    }

    /** Evita que nomes iniciados por fórmula sejam executados ao abrir o CSV no Excel. */
    private function csvRow($handle, array $row): void
    {
        fputcsv($handle, array_map(
            fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value,
            $row,
        ));
    }

    private function report(Request $request, Board $board): BoardReport
    {
        $period = $request->string('periodo', 'todos')->toString();

        $start = $request->filled('de')
            ? Carbon::parse($request->string('de')->toString())->startOfDay()
            : match ($period) {
                'semana' => Carbon::now()->startOfWeek(),
                'mes' => Carbon::now()->startOfMonth(),
                default => null,
            };

        $end = $request->filled('ate')
            ? Carbon::parse($request->string('ate')->toString())->endOfDay()
            : match ($period) {
                'semana' => Carbon::now()->endOfWeek(),
                'mes' => Carbon::now()->endOfMonth(),
                default => null,
            };

        return new BoardReport(
            $board,
            $start,
            $end,
            $request->input('status', 'todos'),
        );
    }
}
