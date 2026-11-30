<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('boards.{boardId}', function ($user, int $boardId) {
    return $user->boards()
        ->where('boards.id', $boardId)
        ->exists()
            ? ['id' => $user->id, 'name' => $user->name]
            : false;
});

Broadcast::channel('notifications.{userId}', function ($user, int $userId) {
    return (int) $user->id === $userId
        ? ['id' => $user->id, 'name' => $user->name]
        : false;
});