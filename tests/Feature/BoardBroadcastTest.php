<?php

namespace Tests\Feature;

use App\Events\BoardUpdated;
use App\Models\Board;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardBroadcastTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app['config']->set('broadcasting.default', 'reverb');

        require base_path('routes/channels.php');
    }

    private function makeBoard(): array
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);

        return [$board, $admin];
    }

    public function test_board_updated_uses_private_channel(): void
    {
        [$board, $admin] = $this->makeBoard();

        $event = new BoardUpdated($board->id, $admin->id, null);

        $this->assertFalse(method_exists($event, 'broadcastAs'), 'board updates must broadcast under the FQCN so it matches Laravel Echo binding');
        $this->assertSame(BoardUpdated::class, get_class($event));
        $this->assertSame($board->id, $event->boardId);
        $this->assertSame($admin->id, $event->actorId);
        $this->assertCount(1, $event->broadcastOn());
        $this->assertInstanceOf(PrivateChannel::class, $event->broadcastOn()[0]);
        $this->assertSame('private-boards.'.$board->id, $event->broadcastOn()[0]->name);
    }

    public function test_member_is_authorized_on_private_board_channel(): void
    {
        [$board, $member] = $this->makeBoard();

        $this->assertTrue($board->fresh()->users()->where('users.id', $member->id)->exists());

        $this->withHeader('X-Socket-ID', '123456.123456')
            ->actingAs($member)
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-boards.'.$board->id,
                'socket_id' => '123456.123456',
            ])
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    public function test_non_member_is_rejected_on_private_board_channel(): void
    {
        [$board] = $this->makeBoard();

        $outsider = User::factory()->create();

        $this->withHeader('X-Socket-ID', '123456.123456')
            ->actingAs($outsider)
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-boards.'.$board->id,
                'socket_id' => '123456.123456',
            ])
            ->assertForbidden();
    }
}