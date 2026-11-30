<?php

namespace App\Policies;

use App\Enums\BoardPermission;
use App\Models\Board;
use App\Models\User;

class BoardPolicy
{
    public function view(User $user, Board $board): bool
    {
        return $board->isMember($user);
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canCreateBoards();
    }

    public function update(User $user, Board $board): bool
    {
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::EDIT_BOARD);
    }

    public function delete(User $user, Board $board): bool
    {
        return $board->userCan($user, BoardPermission::DELETE_BOARD);
    }

    public function manageMembers(User $user, Board $board): bool
    {
        return $board->userCan($user, BoardPermission::MANAGE_MEMBERS);
    }

    public function managePermissions(User $user, Board $board): bool
    {
        return $board->userCan($user, BoardPermission::MANAGE_PERMISSIONS);
    }

    public function manageTags(User $user, Board $board): bool
    {
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::MANAGE_TAGS);
    }

    public function manageSystems(User $user, Board $board): bool
    {
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::MANAGE_SYSTEMS);
    }

    public function managePriorities(User $user, Board $board): bool
    {
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::MANAGE_PRIORITIES);
    }

    public function manageTypes(User $user, Board $board): bool
    {
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::MANAGE_TYPES);
    }

    public function manageWallpaper(User $user, Board $board): bool
    {
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::CHANGE_WALLPAPER);
    }

    public function viewReports(User $user, Board $board): bool
    {
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::VIEW_REPORTS);
    }
}
