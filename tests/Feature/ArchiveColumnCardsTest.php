<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ArchiveColumnCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_archive_all_cards_in_column(): void
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $column = Column::create(['board_id' => $board->id, 'name' => 'Done', 'position' => 0]);
        $activeA = Card::create(['column_id' => $column->id, 'title' => 'A', 'position' => 0]);
        $activeB = Card::create(['column_id' => $column->id, 'title' => 'B', 'position' => 1]);
        $archived = Card::create(['column_id' => $column->id, 'title' => 'C', 'position' => 2]);
        $archived->update(['archived_at' => now()]);

        auth()->login($admin);

        Livewire::test(Show::class, ['board' => $board])
            ->call('archiveColumnCards', $column->id)
            ->assertHasNoErrors();

        $this->assertNotNull($activeA->fresh()->archived_at);
        $this->assertNotNull($activeB->fresh()->archived_at);
        $this->assertNotNull($archived->fresh()->archived_at);
    }

    public function test_member_cannot_archive_column_cards(): void
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $board->users()->attach($member->id, ['role' => 'member']);
        $column = Column::create(['board_id' => $board->id, 'name' => 'Done', 'position' => 0]);
        $card = Card::create(['column_id' => $column->id, 'title' => 'A', 'position' => 0]);

        auth()->login($member);

        $component = app(Show::class);
        $component->board = $board;

        $method = new ReflectionMethod(Show::class, 'archiveColumnCards');
        $method->setAccessible(true);

        try {
            $method->invoke($component, $column);
            $this->fail('Expected HttpException 403 was not thrown.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertNull($card->fresh()->archived_at);
    }
}