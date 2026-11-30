<?php

namespace App\Policies;

use App\Enums\BoardPermission;
use App\Models\Card;
use App\Models\CardAttachment;
use App\Models\CardComment;
use App\Models\Column;
use App\Models\User;

class CardPolicy
{
    private function board(Card $card)
    {
        return $card->columnIgnoringArchive()?->board;
    }

    private function isAssigned(Card $card, User $user): bool
    {
        return $card->assignees()->whereKey($user->id)->exists()
            || $card->testers()->whereKey($user->id)->exists();
    }

    public function create(User $user, Column $column): bool
    {
        return $column->board->userCan($user, BoardPermission::CREATE_CARD);
    }

    public function createVersion(User $user, Column $column): bool
    {
        return $column->board->userCan($user, BoardPermission::CREATE_VERSION);
    }

    public function view(User $user, Card $card): bool
    {
        $board = $this->board($card);
        return $board !== null && $board->isMember($user);
    }

    public function viewHistory(User $user, Card $card): bool
    {
        $board = $this->board($card);
        if (! $board) {
            return false;
        }
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::VIEW_HISTORY);
    }

    public function update(User $user, Card $card): bool
    {
        $board = $this->board($card);
        if (! $board || $card->isLocked()) {
            return false;
        }
        if ($board->isAdmin($user)) {
            return true;
        }
        // Full edit permission OR assigned (for allowed fields - enforced in UI/Livewire)
        if ($board->userCan($user, BoardPermission::EDIT_CARD)) {
            return true;
        }
        return $this->isAssigned($card, $user);
    }

    public function delete(User $user, Card $card): bool
    {
        $board = $this->board($card);
        if (! $board) {
            return false;
        }
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::DELETE_CARD);
    }

    public function archive(User $user, Card $card): bool
    {
        $board = $this->board($card);
        if (! $board) {
            return false;
        }
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::ARCHIVE_CARD);
    }

    public function conclude(User $user, Card $card): bool
    {
        $board = $this->board($card);
        if (! $board) {
            return false;
        }
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::CONCLUDE_CARD);
    }

    public function move(User $user, Card $card): bool
    {
        $board = $this->board($card);
        if (! $board) {
            return false;
        }
        if ($board->isAdmin($user)) {
            return true;
        }
        if ($board->userCan($user, BoardPermission::MOVE_CARD_ANY)) {
            return true;
        }
        // Base rule: move if assigned as dev/tester/responsável (assignee)
        return $this->isAssigned($card, $user);
    }

    public function moveCopyBetweenBoards(User $user, Card $card): bool
    {
        $board = $this->board($card);
        if (! $board) {
            return false;
        }
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::MOVE_COPY_BETWEEN_BOARDS);
    }

    public function comment(User $user, Card $card): bool
    {
        $board = $this->board($card);
        return $board !== null && $board->isMember($user) && ! $card->isLocked();
    }

    public function attach(User $user, Card $card): bool
    {
        if ($card->isLocked()) {
            return false;
        }
        $board = $this->board($card);
        if ($board === null || ! $board->isMember($user)) {
            return false;
        }
        if ($board->isAdmin($user) || $board->userCan($user, BoardPermission::ATTACH_ANY)) {
            return true;
        }
        // Base rule: only if assigned as dev/tester
        return $this->isAssigned($card, $user);
    }

    public function deleteAttachment(User $user, CardAttachment $attachment): bool
    {
        if ($attachment->card->isLocked()) {
            return false;
        }
        if ($attachment->user_id === $user->id) {
            return true;
        }
        return $attachment->card->columnIgnoringArchive()?->board->isAdmin($user) ?? false;
    }

    public function manageChecklist(User $user, Card $card): bool
    {
        if ($card->isLocked()) {
            return false;
        }
        $board = $this->board($card);
        if ($board === null || ! $board->isMember($user)) {
            return false;
        }
        if ($board->isAdmin($user) || $board->userCan($user, BoardPermission::MANAGE_CHECKLIST_ANY)) {
            return true;
        }
        return $this->isAssigned($card, $user);
    }

    public function toggleChecklist(User $user, Card $card): bool
    {
        if ($card->isLocked()) {
            return false;
        }
        $board = $this->board($card);
        if ($board === null || ! $board->isMember($user)) {
            return false;
        }
        if ($board->isAdmin($user) || $board->userCan($user, BoardPermission::TOGGLE_CHECKLIST_ANY)) {
            return true;
        }
        return $this->isAssigned($card, $user);
    }

    public function react(User $user, CardComment $comment): bool
    {
        $board = $comment->card?->columnIgnoringArchive()?->board;

        return $board !== null && $board->isMember($user);
    }

    public function updateComment(User $user, CardComment $comment): bool
    {
        if ($comment->user_id !== $user->id) {
            return false;
        }
        return $comment->card?->columnIgnoringArchive()?->board->isMember($user);
    }

    public function deleteComment(User $user, CardComment $comment): bool
    {
        $board = $comment->card?->columnIgnoringArchive()?->board;
        if (! $board) {
            return false;
        }
        if ($board->isAdmin($user)) {
            return true;
        }
        return $comment->user_id === $user->id;
    }
}
