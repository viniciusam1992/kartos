<?php

namespace App\Reports;

use App\Models\Board;
use App\Models\Card;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Agregacoes do relatorio de um quadro. Usado pela pagina Livewire e pelas
 * exportacoes (CSV/PDF) para nao duplicar a logica.
 */
class BoardReport
{
    public function __construct(
        private readonly Board $board,
        private readonly ?Carbon $start = null,
        private readonly ?Carbon $end = null,
        private readonly string $status = 'todos',
    ) {}

    public function baseQuery(): Builder
    {
        return Card::query()
            ->withoutGlobalScope('active')
            ->whereHas('column', fn (Builder $column) => $column->withoutGlobalScope('active')->where('board_id', $this->board->id))
            ->when($this->start, fn (Builder $query) => $query->where('created_at', '>=', $this->start))
            ->when($this->end, fn (Builder $query) => $query->where('created_at', '<=', $this->end))
            ->when($this->status === 'abertas', fn (Builder $query) => $query->where('is_done', false))
            ->when($this->status === 'concluidas', fn (Builder $query) => $query->where('is_done', true));
    }

    /**
     * @return array<string, int>
     */
    public function summary(): array
    {
        $query = $this->baseQuery();

        $total = (clone $query)->count();
        $done = (clone $query)->where('is_done', true)->count();
        $overdue = (clone $query)->where('is_done', false)->whereNotNull('due_date')->where('due_date', '<', today())->count();
        $archived = (clone $query)->whereNotNull('archived_at')->count();

        return [
            'total' => $total,
            'done' => $done,
            'open' => $total - $done,
            'archived' => $archived,
            'overdue' => $overdue,
            'rate' => $total > 0 ? (int) round($done / $total * 100) : 0,
        ];
    }

    /**
     * @return array<string, int|float|null>
     */
    public function timings(): array
    {
        $rows = (clone $this->baseQuery())
            ->whereNotNull('done_at')
            ->get(['start_date', 'due_date', 'done_at', 'created_at']);

        $leadTotal = 0;
        $leadCount = 0;
        $onTime = 0;
        $late = 0;

        foreach ($rows as $card) {
            $start = $card->start_date ?? $card->created_at;

            if ($start !== null && $card->done_at !== null) {
                $leadTotal += max(0, $start->diffInDays($card->done_at, false));
                $leadCount++;
            }

            if ($card->due_date !== null && $card->done_at !== null) {
                $card->done_at->lte($card->due_date->endOfDay()) ? $onTime++ : $late++;
            }
        }

        $pending = (clone $this->baseQuery())
            ->where('is_done', false)
            ->whereNotNull('start_date')
            ->avg(DB::raw('datediff(ifnull(due_date, curdate()), start_date)'));

        return [
            'lead_avg' => $leadCount > 0 ? round($leadTotal / $leadCount, 1) : null,
            'lead_count' => $leadCount,
            'on_time' => $onTime,
            'late' => $late,
            'pending_days_avg' => $pending !== null ? round((float) $pending, 1) : null,
        ];
    }

    /**
     * @return Collection<int, object>
     */
    public function byMember()
    {
        $rows = DB::table('card_user')
            ->join('cards', 'cards.id', '=', 'card_user.card_id')
            ->join('columns', 'columns.id', '=', 'cards.column_id')
            ->where('columns.board_id', $this->board->id)
            ->whereIn('card_user.role', ['developer', 'tester'])
            ->when($this->start, fn ($q) => $q->where('cards.created_at', '>=', $this->start))
            ->when($this->end, fn ($q) => $q->where('cards.created_at', '<=', $this->end))
            ->when($this->status === 'abertas', fn ($q) => $q->where('cards.is_done', false))
            ->when($this->status === 'concluidas', fn ($q) => $q->where('cards.is_done', true))
            ->groupBy('card_user.user_id')
            ->selectRaw('card_user.user_id as user_id')
            ->selectRaw("count(distinct case when card_user.role = 'developer' then card_user.card_id end) as developed")
            ->selectRaw("count(distinct case when card_user.role = 'tester' then card_user.card_id end) as tested")
            ->selectRaw("count(distinct case when card_user.role = 'developer' and cards.is_done then card_user.card_id end) as developed_done")
            ->selectRaw("count(distinct case when card_user.role = 'tester' and cards.is_done then card_user.card_id end) as tested_done")
            ->get();

        $names = $this->board->users()->whereIn('users.id', $rows->pluck('user_id'))->pluck('users.name', 'users.id');

        return $rows
            ->map(fn (object $row) => (object) [
                'id' => $row->user_id,
                'name' => $names[$row->user_id] ?? '—',
                'developed' => (int) $row->developed,
                'developed_done' => (int) $row->developed_done,
                'tested' => (int) $row->tested,
                'tested_done' => (int) $row->tested_done,
            ])
            ->sortByDesc(fn (object $row) => $row->developed + $row->tested)
            ->values();
    }

    /**
     * @return Collection<int, object>
     */
    public function distribution(string $dimension)
    {
        return match ($dimension) {
            'priority' => $this->groupedBy($this->baseQuery(), 'cards.priority_id', 'priorities'),
            'type' => $this->groupedBy($this->baseQuery(), 'cards.type_id', 'types'),
            'system' => $this->groupedBy($this->baseQuery(), 'cards.system_id', 'systems'),
            'tag' => $this->byTag($this->baseQuery()),
            default => collect(),
        };
    }

    /**
     * @return Collection<int, object>
     */
    private function groupedBy(Builder $query, string $foreignKey, string $table)
    {
        $counts = (clone $query)
            ->selectRaw("{$foreignKey} as ref_id")
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when is_done then 1 else 0 end) as done')
            ->groupBy($foreignKey)
            ->get();

        $labels = DB::table($table)->where('board_id', $this->board->id)->pluck('name', 'id');

        return $counts
            ->map(fn (object $row) => (object) [
                'name' => $row->ref_id ? ($labels[$row->ref_id] ?? '—') : __('app.reports.unset'),
                'total' => (int) $row->total,
                'done' => (int) $row->done,
            ])
            ->sortByDesc('total')
            ->values();
    }

    /**
     * @return Collection<int, object>
     */
    private function byTag(Builder $query)
    {
        $cardIds = (clone $query)->pluck('id');

        if ($cardIds->isEmpty()) {
            return collect();
        }

        return DB::table('card_tag')
            ->join('tags', 'tags.id', '=', 'card_tag.tag_id')
            ->whereIn('card_tag.card_id', $cardIds)
            ->groupBy('tags.id', 'tags.name')
            ->selectRaw('tags.name as name, count(*) as total')
            ->get()
            ->map(fn (object $row) => (object) [
                'name' => $row->name,
                'total' => (int) $row->total,
                'done' => 0,
            ])
            ->sortByDesc('total')
            ->values();
    }

    public function cards()
    {
        return $this->baseQuery()
            ->with(['column:id,name', 'priority:id,name,color', 'type:id,name,color,emoji'])
            ->orderByDesc('is_done')
            ->orderByDesc('updated_at');
    }
}
