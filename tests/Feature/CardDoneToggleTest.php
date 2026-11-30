<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CardDoneToggleTest extends TestCase
{
    use RefreshDatabase;

    private function boardWithColumnAndCard(array $cardProps = []): array
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $column = Column::create(['board_id' => $board->id, 'name' => 'To do', 'position' => 0]);
        $card = Card::create(array_merge(['column_id' => $column->id, 'title' => 'Tarefa'], $cardProps));

        return [$board, $column, $card, $admin];
    }

    public function test_card_is_not_done_by_default(): void
    {
        [, , $card] = $this->boardWithColumnAndCard();

        $this->assertFalse((bool) $card->fresh()->is_done);
    }

    public function test_toggle_marks_card_as_done(): void
    {
        [$board, , $card, $admin] = $this->boardWithColumnAndCard();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('toggleCardDone', $card->id);

        $this->assertTrue($card->fresh()->is_done);
    }

    public function test_toggle_reopens_card(): void
    {
        [$board, , $card, $admin] = $this->boardWithColumnAndCard(['is_done' => true]);

        $this->assertTrue($card->fresh()->is_done);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('toggleCardDone', $card->id);

        $this->assertFalse($card->fresh()->is_done);
    }

    public function test_member_cannot_mark_card_as_done(): void
    {
        [$board, , $card] = $this->boardWithColumnAndCard();

        $member = User::factory()->create();
        $board->users()->attach($member->id, ['role' => 'member']);

        $this->withoutExceptionHandling();
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        Livewire::actingAs($member)
            ->test(Show::class, ['board' => $board])
            ->call('toggleCardDone', $card->id);
    }

    public function test_render_shows_line_through_for_done_card(): void
    {
        [$board, , , $admin] = $this->boardWithColumnAndCard(['is_done' => true]);

        $html = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->html();

        $this->assertStringContainsString('card-done', $html);
        $this->assertStringContainsString('Tarefa', $html);
    }
}