<?php

namespace Tests\Feature;

use App\Livewire\Board\Reports;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\Priority;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class BoardReportsTest extends TestCase
{
    use RefreshDatabase;

    private function board(): array
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();

        $board = Board::create(['name' => 'Reports Board']);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $board->users()->attach($member->id, ['role' => 'member']);

        $todo = Column::create(['board_id' => $board->id, 'name' => 'A Fazer', 'position' => 0]);
        $done = Column::create(['board_id' => $board->id, 'name' => 'Concluido', 'position' => 1]);

        $priority = Priority::create(['board_id' => $board->id, 'name' => 'Alta', 'color' => '#f00', 'sort' => 1]);

        $open = Card::create([
            'column_id' => $todo->id,
            'title' => 'Aberta',
            'position' => 0,
            'start_date' => today()->subDays(4),
            'due_date' => today()->addDays(2),
            'priority_id' => $priority->id,
        ]);
        $open->assignees()->attach($admin->id, ['role' => 'developer']);

        $finished = Card::create([
            'column_id' => $done->id,
            'title' => 'Concluida',
            'position' => 0,
            'start_date' => today()->subDays(10),
            'due_date' => today()->subDays(6),
            'is_done' => true,
            'done_at' => today()->subDays(5),
            'priority_id' => $priority->id,
        ]);
        $finished->assignees()->attach($admin->id, ['role' => 'developer']);

        $overdue = Card::create([
            'column_id' => $todo->id,
            'title' => 'Atrasada',
            'position' => 1,
            'due_date' => today()->subDays(3),
        ]);

        return [$board, $admin, $member, $open, $finished, $overdue];
    }

    public function test_admin_can_open_reports_page_and_member_cannot(): void
    {
        [$board, $admin, $member] = $this->board();

        $this->actingAs($admin)
            ->get(route('boards.reports', $board))
            ->assertOk()
            ->assertSee(__('app.reports.title'));

        $this->actingAs($member)
            ->get(route('boards.reports', $board))
            ->assertForbidden();
    }

    public function test_summary_counts(): void
    {
        [$board, $admin] = $this->board();

        Livewire::actingAs($admin)
            ->test(Reports::class, ['board' => $board])
            ->assertViewHas('distributions', fn ($d) => $d['priority']->first()->total === 2);

        $report = new \App\Reports\BoardReport($board);

        $this->assertSame(
            ['total' => 3, 'done' => 1, 'open' => 2, 'archived' => 0, 'overdue' => 1, 'rate' => 33],
            $report->summary()
        );

        $timings = $report->timings();
        $this->assertSame(5.0, $timings['lead_avg']);
        $this->assertSame(0, $timings['on_time']);
        $this->assertSame(1, $timings['late']);
    }

    public function test_toggle_done_sets_and_clears_done_at(): void
    {
        [$board, $admin, $member, $open] = $this->board();

        auth()->login($admin);

        Livewire::test(\App\Livewire\Board\Show::class, ['board' => $board])
            ->call('toggleCardDone', $open->id);

        $this->assertNotNull($open->fresh()->done_at);

        Livewire::test(\App\Livewire\Board\Show::class, ['board' => $board])
            ->call('toggleCardDone', $open->id);

        $this->assertNull($open->fresh()->done_at);
    }

    public function test_csv_neutraliza_formula_no_nome_do_quadro(): void
    {
        [$board, $admin] = $this->board();
        $board->update(['name' => '=HYPERLINK("http://x")']);

        $content = $this->actingAs($admin)
            ->get(route('boards.reports.csv', $board))
            ->streamedContent();

        $this->assertStringContainsString('\'=HYPERLINK', $content);
    }

    public function test_csv_and_pdf_exports_require_admin_and_download(): void
    {
        [$board, $admin, $member] = $this->board();

        $this->actingAs($member)
            ->get(route('boards.reports.csv', $board))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('boards.reports.csv', $board))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($admin)
            ->get(route('boards.reports.pdf', $board))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
