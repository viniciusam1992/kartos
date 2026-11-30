<?php

namespace App\Support;

use Illuminate\Support\Collection;

class Mentions
{
    public static function mentionedUsers(string $text, Collection|array $members): array
    {
        $text = (string) $text;

        if ($text === '') {
            return [];
        }

        $names = [];
        foreach ($members as $member) {
            $name = trim(is_object($member) ? ($member->name ?? '') : ($member['name'] ?? ''));
            $id = (int) (is_object($member) ? ($member->id ?? 0) : ($member['id'] ?? 0));

            if ($name !== '' && $id > 0) {
                $names[$name] = $id;
            }
        }

        $mentioned = [];
        foreach ($names as $name => $id) {
            $pattern = '/(?<![a-zA-ZÀ-ÿ0-9_@])@('
                . preg_quote($name, '/')
                . ')(?![a-zA-ZÀ-ÿ0-9_.@])/iu';

            if (preg_match_all($pattern, $text, $matches) > 0) {
                $mentioned[$id] = true;
            }
        }

        return array_keys($mentioned);
    }
}