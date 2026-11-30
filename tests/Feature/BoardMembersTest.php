<?php

namespace Tests\Feature;

use App\Livewire\Board\Members;
use App\Models\Board;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BoardMembersTest extends TestCase
{
    use RefreshDatabase;

    private function boardWithAdmins(int $admins = 1): array
    {
        $board = Board::create(['name' => 'B']);
        $users = User::factory()->count($admins)->create();

        foreach ($users as $user) {
            $board->users()->attach($user->id, ['role' => 'admin']);
        }

        return [$board, $users];
    }

    public function test_unknown_email_shows_a_toast_that_there_is_no_account(): void
    {
        [$board, $users] = $this->boardWithAdmins();

        Livewire::actingAs($users[0])
            ->test(Members::class, ['board' => $board])
            ->set('newMemberEmail', 'naoexiste@example.com')
            ->call('addMember')
            ->assertHasNoErrors()
            ->assertDispatched('toast', type: 'error', message: __('app.members.no_account'));

        $this->assertDatabaseCount('board_user', 1);
    }

    public function test_existing_member_shows_a_toast_instead_of_an_inline_error(): void
    {
        [$board, $users] = $this->boardWithAdmins();

        Livewire::actingAs($users[0])
            ->test(Members::class, ['board' => $board])
            ->set('newMemberEmail', $users[0]->email)
            ->call('addMember')
            ->assertHasNoErrors()
            ->assertDispatched('toast', type: 'error', message: __('app.members.already_member'));

        $this->assertDatabaseCount('board_user', 1);
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        [$board, $users] = $this->boardWithAdmins();

        Livewire::actingAs($users[0])
            ->test(Members::class, ['board' => $board])
            ->call('changeRole', $users[0]->id, 'member')
            ->assertDispatched('toast', type: 'error', message: __('app.members.last_admin_role_error'));

        $this->assertSame('admin', $board->users()->find($users[0]->id)->pivot->role);
    }

    public function test_last_admin_cannot_be_removed(): void
    {
        [$board, $users] = $this->boardWithAdmins();

        Livewire::actingAs($users[0])
            ->test(Members::class, ['board' => $board])
            ->call('removeMember', $users[0]->id)
            ->assertDispatched('toast', type: 'error', message: __('app.members.last_admin_remove_error'));

        $this->assertTrue($board->isMember($users[0]));
    }

    public function test_last_admin_row_offers_no_role_or_remove_controls(): void
    {
        [$board, $users] = $this->boardWithAdmins();

        Livewire::actingAs($users[0])
            ->test(Members::class, ['board' => $board])
            ->assertSee(__('app.members.last_admin_locked'))
            ->assertDontSee('user-minus');
    }

    public function test_admin_can_be_demoted_when_another_admin_exists(): void    {
        [$board, $users] = $this->boardWithAdmins(2);

        Livewire::actingAs($users[0])
            ->test(Members::class, ['board' => $board])
            ->call('changeRole', $users[1]->id, 'member')
            ->assertDispatched('toast', type: 'success', message: __('app.members.role_updated'));

        $this->assertSame('member', $board->users()->find($users[1]->id)->pivot->role);
        $this->assertSame(1, $board->users()->wherePivot('role', 'admin')->count());
    }
}
