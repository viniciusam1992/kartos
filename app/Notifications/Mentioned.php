<?php

namespace App\Notifications;

use App\Models\Board;
use App\Models\Card;
use App\Models\CardComment;
use App\Models\User;
use App\Support\Markdown;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Notifications\Notification;

class Mentioned extends Notification
{
    use Queueable;

    public function __construct(
        public User $actor,
        public Board $board,
        public Card $card,
        public ?CardComment $comment = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $snippet = null;

        if ($this->comment !== null) {
            $plain = Markdown::toPlainText($this->comment->body);
            $snippet = mb_strimwidth(preg_replace('/\s+/u', ' ', $plain) ?? $plain, 0, 120, '…');
        }

        return [
            'category' => 'mention',
            'actor_id' => $this->actor->id,
            'actor_name' => $this->actor->name,
            'board_id' => $this->board->id,
            'board_name' => $this->board->name,
            'card_id' => $this->card->id,
            'card_title' => $this->card->title,
            'comment_id' => $this->comment?->id,
            'comment_snippet' => $snippet,
            'url' => route('boards.cards.show', [$this->board, $this->card]),
        ];
    }
}