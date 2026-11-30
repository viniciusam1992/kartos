<?php

namespace App\Livewire\Board;

use App\Enums\BoardPermission;
use App\Models\Board;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Members extends Component
{
    #[Layout('layouts.app')]
    #[Title('app.titles.members')]

    public Board $board;

    public string $newMemberEmail = '';

    public string $newMemberRole = 'member';

    public bool $canManageMembers = false;

    public bool $canManagePermissions = false;

    public function mount(Board $board)
    {
        $this->canManageMembers = Gate::allows('manageMembers', $board);
        $this->canManagePermissions = Gate::allows('managePermissions', $board);

        abort_unless($this->canManageMembers || $this->canManagePermissions, 403);

        $this->board = $board;
    }

    public function getMembersProperty()
    {
        return $this->board->users()
            ->get(['users.id', 'users.name', 'users.email', 'users.avatar_path']);
    }

    public function hasPermission(int $userId, string $permission): bool
    {
        return $this->board->memberPermissions()
            ->where('user_id', $userId)
            ->where('permission', $permission)
            ->exists();
    }

    public function togglePermission(int $userId, string $permission): void
    {
        Gate::authorize('managePermissions', $this->board);

        $enum = BoardPermission::tryFrom($permission);

        abort_unless(
            $enum && ! in_array($enum, [
                BoardPermission::MANAGE_MEMBERS,
                BoardPermission::MANAGE_PERMISSIONS,
                BoardPermission::DELETE_BOARD,
            ], true),
            403,
            __('app.permissions.immutable_permission')
        );

        $existing = $this->board->memberPermissions()
            ->where('user_id', $userId)
            ->where('permission', $permission);

        if ($existing->exists()) {
            $existing->delete();
        } else {
            $this->board->memberPermissions()->updateOrCreate(
                ['board_id' => $this->board->id, 'user_id' => $userId, 'permission' => $permission],
                []
            );
        }

        $this->dispatch('toast', type: 'success', message: __('app.permissions.permission_updated'));
    }

    public function addMember()
    {
        Gate::authorize('manageMembers', $this->board);

        $validated = $this->validate([
            'newMemberEmail' => ['required', 'email'],
            'newMemberRole' => ['required', 'in:admin,member'],
        ]);

        $user = User::where('email', $validated['newMemberEmail'])->first();

        if (! $user) {
            $this->dispatch('toast', type: 'error', message: __('app.members.no_account'));

            return;
        }

        if ($this->board->isMember($user)) {
            $this->dispatch('toast', type: 'error', message: __('app.members.already_member'));

            return;
        }

        $this->board->users()->attach($user->id, ['role' => $validated['newMemberRole']]);

        if ($validated['newMemberRole'] === 'member') {
            $this->board->memberPermissions()->insert(
                collect(BoardPermission::defaultMemberPermissions())
                    ->map(fn (BoardPermission $p) => [
                        'board_id' => $this->board->id,
                        'user_id' => $user->id,
                        'permission' => $p->value,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                    ->toArray()
            );
        }

        $this->reset('newMemberEmail');

        $this->newMemberRole = 'member';

        $this->dispatch('toast', type: 'success', message: __('app.members.member_added'));
    }

    public function changeRole(int $memberId, string $role)
    {
        $member = User::findOrFail($memberId);

        Gate::authorize('manageMembers', $this->board);

        $currentRole = $this->board->users()->find($memberId)?->pivot->role ?? 'member';

        abort_if($role === $currentRole, 400, __('app.members.same_role'));

        if ($role !== 'admin' && $this->isLastAdmin($member)) {
            $this->dispatch('toast', type: 'error', message: __('app.members.last_admin_role_error'));

            return;
        }

        $this->board->users()->updateExistingPivot($member->id, ['role' => $role]);

        $this->dispatch('toast', type: 'success', message: __('app.members.role_updated'));
    }

    public function removeMember(User $member)
    {
        Gate::authorize('manageMembers', $this->board);

        if ($this->isLastAdmin($member)) {
            $this->dispatch('toast', type: 'error', message: __('app.members.last_admin_remove_error'));

            return;
        }

        $this->board->users()->detach($member->id);
        $this->board->memberPermissions()->where('user_id', $member->id)->delete();

        $this->dispatch('toast', type: 'success', message: __('app.members.member_removed'));
    }

    private function isLastAdmin(User $member): bool
    {
        return ($this->board->users()->find($member->id)?->pivot->role ?? 'member') === 'admin'
            && $this->board->users()
                ->wherePivot('role', 'admin')
                ->count() === 1;
    }

    public function render()
    {
        return view('livewire.board.members');
    }
}