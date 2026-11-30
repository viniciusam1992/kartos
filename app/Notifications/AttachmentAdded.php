<?php

namespace App\Notifications;

use App\Models\Board;
use App\Models\Card;
use App\Models\CardAttachment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AttachmentAdded extends Notification
{
    use Queueable;

    public function __construct(
        public User $actor,
        public Board $board,
        public Card $card,
        public CardAttachment $attachment,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'attachment',
            'actor_id' => $this->actor->id,
            'actor_name' => $this->actor->name,
            'board_id' => $this->board->id,
            'board_name' => $this->board->name,
            'card_id' => $this->card->id,
            'card_title' => $this->card->title,
            'attachment_id' => $this->attachment->id,
            'attachment_name' => $this->attachment->original_name,
            'url' => route('boards.cards.show', [$this->board, $this->card]),
        ];
    }
}
