<?php

namespace App\Policies;

use App\Enums\BoardPermission;
use App\Models\Board;
use App\Models\Column;
use App\Models\User;

class ColumnPolicy
{
    public function create(User $user, Board $board): bool
    {
        return $board->userCan($user, BoardPermission::CREATE_COLUMN);
    }

    public function update(User $user, Column $column): bool
    {
        return $column->board->userCan($user, BoardPermission::EDIT_COLUMN);
    }

    public function delete(User $user, Column $column): bool
    {
        return $column->board->userCan($user, BoardPermission::DELETE_COLUMN);
    }
}