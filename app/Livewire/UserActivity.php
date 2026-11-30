<?php

namespace App\Livewire;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class UserActivity extends Component
{
    use WithPagination;

    #[Layout('layouts.app')]
    #[Title('app.titles.user_activity')]

    public User $user;

    #[Url(as: 'tab', except: 'feitas')]
    public string $tab = 'feitas';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'quadro', except: '')]
    public string $board = '';

    #[Url(as: 'status', except: 'todas')]
    public string $status = 'todas';

    #[Url(as: 'periodo', except: 'semana')]
    public string $period = 'semana';

    public function mount(User $user): void
    {
        $this->user = $user;
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'testadas' ? 'testadas' : 'feitas';
        $this->resetPage();
    }

    public function setPeriod(string $period): void
    {
        $this->period = $period === 'mes' ? 'mes' : 'semana';
    }

    public function updated(string $property): void
    {
        if ($property !== 'page') {
            $this->resetPage();
        }
    }

    /**
     * Colunas dos quadros que o visitante logado pode ver.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function accessibleColumnIds(): array
    {
        $boardIds = Board::query()
            ->whereHas('users', fn (Builder $query) => $query->where('user_id', Auth::id()))
            ->pluck('id')
            ->all();

        if ($boardIds === []) {
            return [];
        }

        return Column::query()->whereIn('board_id', $boardIds)->pluck('id')->all();
    }

    #[Computed]
    public function relation(): string
    {
        return $this->tab === 'testadas' ? 'testers' : 'assignees';
    }

    private function baseQuery(): Builder
    {
        $columnIds = $this->accessibleColumnIds();

        return Card::query()
            ->whereIn('column_id', $columnIds)
            ->whereHas($this->relation(), fn (Builder $query) => $query->where('users.id', $this->user->id));
    }

    #[Computed]
    public function cards(): LengthAwarePaginator
    {
        return $this->baseQuery()
            ->with([
                'column:id,name,board_id,position',
                'column.board:id,name',
                'priority:id,name,color',
                'type:id,name,color,emoji',
            ])
            ->when($this->search !== '', fn (Builder $query) => $query->where('title', 'like', '%'.$this->search.'%'))
            ->when($this->board !== '', fn (Builder $query) => $query->whereHas(
                'column',
                fn (Builder $column) => $column->where('board_id', (int) $this->board)
            ))
            ->when($this->status === 'concluidas', fn (Builder $query) => $query->where('is_done', true))
            ->when($this->status === 'abertas', fn (Builder $query) => $query->where('is_done', false))
            ->orderByDesc('is_done')
            ->orderByDesc('updated_at')
            ->paginate(12);
    }

    #[Computed]
    public function stats(): array
    {
        $columnIds = $this->accessibleColumnIds();

        $count = function (string $relation, bool $doneOnly = false) use ($columnIds): int {
            if ($columnIds === []) {
                return 0;
            }

            return Card::query()
                ->whereIn('column_id', $columnIds)
                ->whereHas($relation, fn (Builder $query) => $query->where('users.id', $this->user->id))
                ->when($doneOnly, fn (Builder $query) => $query->where('is_done', true))
                ->count();
        };

        $developedTotal = $count('assignees');
        $developedDone = $count('assignees', true);
        $testedTotal = $count('testers');
        $testedDone = $count('testers', true);

        $rate = fn (int $done, int $total): int => $total > 0 ? (int) round($done / $total * 100) : 0;

        return [
            'developed_total' => $developedTotal,
            'developed_done' => $developedDone,
            'developed_open' => $developedTotal - $developedDone,
            'developed_rate' => $rate($developedDone, $developedTotal),
            'tested_total' => $testedTotal,
            'tested_done' => $testedDone,
            'tested_open' => $testedTotal - $testedDone,
            'tested_rate' => $rate($testedDone, $testedTotal),
        ];
    }

    /**
     * Quantitativo por quadro, apenas nos quadros visíveis ao visitante.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    #[Computed]
    public function byBoard()
    {
        $columnIds = $this->accessibleColumnIds();

        if ($columnIds === []) {
            return collect();
        }

        $rows = DB::table('card_user')
            ->join('cards', 'cards.id', '=', 'card_user.card_id')
            ->join('columns', 'columns.id', '=', 'cards.column_id')
            ->where('card_user.user_id', $this->user->id)
            ->whereIn('card_user.role', ['developer', 'tester'])
            ->whereIn('columns.id', $columnIds)
            ->whereNull('cards.archived_at')
            ->groupBy('columns.board_id')
            ->selectRaw('columns.board_id as board_id')
            ->selectRaw("sum(case when card_user.role = 'developer' then 1 else 0 end) as developed")
            ->selectRaw("sum(case when card_user.role = 'tester' then 1 else 0 end) as tested")
            ->selectRaw('count(distinct cards.id) as total')
            ->get()
            ->keyBy('board_id');

        $boards = Board::query()
            ->whereIn('id', $rows->keys())
            ->pluck('name', 'id');

        return $rows
            ->map(fn (object $row) => (object) [
                'id' => $row->board_id,
                'name' => $boards[$row->board_id] ?? '—',
                'developed' => (int) $row->developed,
                'tested' => (int) $row->tested,
                'total' => (int) $row->total,
            ])
            ->sortByDesc('total')
            ->values();
    }

    /**
     * Série histórica de tarefas atribuídas (por semana ou por mês).
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function chart(): array
    {
        $buckets = $this->period === 'mes' ? 6 : 8;
        $byMonth = $this->period === 'mes';

        $now = Carbon::now()->startOfDay();
        $start = $byMonth
            ? $now->copy()->startOfMonth()->subMonths($buckets - 1)
            : $now->copy()->startOfWeek()->subWeeks($buckets - 1);

        $periods = collect(range(0, $buckets - 1))
            ->map(fn (int $i) => $byMonth
                ? $start->copy()->addMonthsNoOverflow($i)
                : $start->copy()->addWeeks($i));

        $indexes = $periods->mapWithKeys(fn (Carbon $date, int $i) => [
            $byMonth ? $date->format('Y-m') : $date->format('o-\WW') => $i,
        ]);

        $series = [
            'developer' => array_fill(0, $buckets, 0),
            'tester' => array_fill(0, $buckets, 0),
        ];

        if ($this->accessibleColumnIds() !== []) {
            DB::table('card_user')
                ->join('cards', 'cards.id', '=', 'card_user.card_id')
                ->join('columns', 'columns.id', '=', 'cards.column_id')
                ->where('card_user.user_id', $this->user->id)
                ->whereIn('card_user.role', ['developer', 'tester'])
                ->whereIn('columns.id', $this->accessibleColumnIds())
                ->whereNull('cards.archived_at')
                ->where('card_user.created_at', '>=', $start)
                ->get(['card_user.role', 'card_user.created_at'])
                ->each(function ($row) use ($indexes, &$series, $byMonth) {
                    $date = Carbon::parse($row->created_at);
                    $index = $indexes->get($byMonth ? $date->format('Y-m') : $date->format('o-\WW'));

                    if ($index !== null) {
                        $series[$row->role][$index]++;
                    }
                });
        }

        return [
            'labels' => $periods
                ->map(fn (Carbon $date) => $byMonth ? $date->translatedFormat('M/y') : $date->format('d/m'))
                ->values()
                ->all(),
            'tips' => $periods
                ->map(fn (Carbon $date) => $byMonth
                    ? $date->translatedFormat('F \d\e Y')
                    : $date->translatedFormat('d/m/Y'))
                ->values()
                ->all(),
            'developed' => $series['developer'],
            'tested' => $series['tester'],
            'total' => array_map(fn ($dev, $test) => $dev + $test, $series['developer'], $series['tester']),
        ];
    }

    public function render()
    {
        return view('livewire.user-activity');
    }
}
