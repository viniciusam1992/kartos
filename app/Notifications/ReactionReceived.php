<?php

namespace App\Notifications;

use App\Models\Board;
use App\Models\Card;
use App\Models\CardComment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReactionReceived extends Notification
{
    use Queueable;

    public function __construct(
        public User $actor,
        public Board $board,
        public Card $card,
        public CardComment $comment,
        public string $emoji,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $snippet = mb_strimwidth(preg_replace('/\s+/u', ' ', trim($this->comment->body)) ?? '', 0, 120, '…');

        return [
            'category' => 'reaction',
            'actor_id' => $this->actor->id,
            'actor_name' => $this->actor->name,
            'board_id' => $this->board->id,
            'board_name' => $this->board->name,
            'card_id' => $this->card->id,
            'card_title' => $this->card->title,
            'comment_id' => $this->comment->id,
            'comment_snippet' => $snippet,
            'emoji' => $this->emoji,
            'url' => route('boards.cards.show', [$this->board, $this->card]),
        ];
    }
}