<?php

namespace App\Livewire\Board;

use App\Models\Board;
use App\Reports\BoardReport;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Reports extends Component
{
    use WithPagination;

    #[Layout('layouts.app')]
    #[Title('app.titles.reports')]
    public Board $board;

    #[Url(as: 'periodo', except: 'todos')]
    public string $period = 'todos';

    #[Url(as: 'de', except: '')]
    public ?string $from = '';

    #[Url(as: 'ate', except: '')]
    public ?string $to = '';

    #[Url(as: 'status', except: 'todos')]
    public string $status = 'todos';

    public function mount(Board $board): void
    {
        Gate::authorize('viewReports', $board);

        $this->board = $board;
    }

    public function setPeriod(string $period): void
    {
        $this->period = in_array($period, ['semana', 'mes', 'todos'], true) ? $period : 'todos';

        if ($this->period !== 'todos') {
            $this->from = '';
            $this->to = '';
        }

        $this->resetPage();
    }

    public function updated(string $property): void
    {
        if ($property !== 'page') {
            $this->resetPage();
        }
    }

    #[Computed]
    public function report(): BoardReport
    {
        return new BoardReport($this->board, $this->start(), $this->end(), $this->status);
    }

    private function start(): ?Carbon
    {
        if ($this->from !== null && $this->from !== '') {
            return Carbon::parse($this->from)->startOfDay();
        }

        return match ($this->period) {
            'semana' => Carbon::now()->startOfWeek(),
            'mes' => Carbon::now()->startOfMonth(),
            default => null,
        };
    }

    private function end(): ?Carbon
    {
        if ($this->to !== null && $this->to !== '') {
            return Carbon::parse($this->to)->endOfDay();
        }

        return match ($this->period) {
            'semana' => Carbon::now()->endOfWeek(),
            'mes' => Carbon::now()->endOfMonth(),
            default => null,
        };
    }

    #[Computed]
    public function summary(): array
    {
        return $this->report()->summary();
    }

    #[Computed]
    public function timings(): array
    {
        return $this->report()->timings();
    }

    #[Computed]
    public function cards(): LengthAwarePaginator
    {
        return $this->report()->cards()->paginate(15);
    }

    public function render()
    {
        $report = $this->report();

        return view('livewire.board.reports', [
            'byMember' => $report->byMember(),
            'distributions' => collect(['priority', 'type', 'system', 'tag'])
                ->mapWithKeys(fn (string $dimension) => [$dimension => $report->distribution($dimension)]),
        ]);
    }
}
