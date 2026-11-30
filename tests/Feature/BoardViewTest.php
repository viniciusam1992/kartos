<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_without_any_permission_can_view_the_board(): void
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);

        $member = User::factory()->create();
        $board->users()->attach($member->id, ['role' => 'member']);

        $this->actingAs($member)
            ->get(route('boards.show', $board))
            ->assertOk()
            ->assertSee('kartos-icon.svg', false);
    }

    public function test_user_not_linked_to_the_board_cannot_view_it(): void
    {
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'B', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);

        $this->actingAs(User::factory()->create())
            ->get(route('boards.show', $board))
            ->assertForbidden();
    }
}
