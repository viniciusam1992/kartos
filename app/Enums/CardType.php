<?php

namespace App\Enums;

enum CardType: string
{
    case TASK = 'task';
    case VERSION = 'version';

    public function label(): string
    {
        return match ($this) {
            self::TASK => __('app.board.card_type_task'),
            self::VERSION => __('app.board.version_badge'),
        };
    }

    public function isVersion(): bool
    {
        return $this === self::VERSION;
    }

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
