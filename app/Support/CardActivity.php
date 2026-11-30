<?php

namespace App\Support;

use App\Models\Card;
use App\Models\CardActionLog;
use Illuminate\Support\Facades\Auth;

class CardActivity
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function record(Card $card, string $action, array $meta = [], bool $system = false): void
    {
        $boardId = $card->boardId();

        if ($boardId === null) {
            return;
        }

        CardActionLog::create([
            'card_id' => $card->id,
            'board_id' => $boardId,
            'user_id' => $system ? null : Auth::id(),
            'action' => $action,
            'meta' => $meta ?: null,
            'created_at' => now(),
        ]);
    }
}
