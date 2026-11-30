<?php

namespace App\Support;

class Avatar
{
    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));

        if (count($parts) >= 2) {
            return mb_strtoupper(
                mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1)
            );
        }

        return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1));
    }
}