<?php

namespace App\Livewire\Board;

use App\Enums\BoardPermission;
use App\Models\Board;
use App\Models\BoardMemberPermission;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Permissions extends Component
{
    #[Layout('layouts.app')]
    #[Title('app.titles.permissions')]

    public Board $board;

    public function mount(Board $board)
    {
        $this->redirectRoute('boards.members', $board, navigate: true);
    }

    public function getMembersProperty()
    {
        return $this->board->users()
            ->where('board_user.role', 'member')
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
            $enum
                && $enum !== BoardPermission::MANAGE_MEMBERS
                && $enum !== BoardPermission::MANAGE_PERMISSIONS
                && $enum !== BoardPermission::DELETE_BOARD,
            403,
            __('app.permissions.immutable_permission')
        );

        if ($this->hasPermission($userId, $permission)) {
            $this->board->memberPermissions()
                ->where('user_id', $userId)
                ->where('permission', $permission)
                ->delete();
        } else {
            $this->board->memberPermissions()->updateOrCreate(
                [
                    'board_id' => $this->board->id,
                    'user_id' => $userId,
                    'permission' => $permission,
                ],
                []
            );
        }

        $this->dispatch('toast', type: 'success', message: __('app.permissions.permission_updated'));
    }

    public function getViewablePermissions(): array
    {
        return BoardPermission::configurable();
    }

    public function render()
    {
        return view('livewire.board.permissions');
    }
}