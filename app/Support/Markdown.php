<?php

namespace App\Support;

class Markdown
{
    public static function toPlainText(?string $markdown): string
    {
        $text = (string) $markdown;

        if (trim($text) === '') {
            return '';
        }

        $text = preg_replace('/`([^`\n]+)`/u', '$1', $text) ?? $text;
        $text = preg_replace('/\[([^\]\n]*)\]\([^)\s]*\)/u', '$1', $text) ?? $text;
        $text = preg_replace('/\*{1,3}|~~/u', '', $text) ?? $text;
        $text = preg_replace('/^[ \t]{0,3}#{1,6}[ \t]*/mu', '', $text) ?? $text;
        $text = preg_replace('/^[ \t]*>[ \t]?/mu', '', $text) ?? $text;
        $text = preg_replace('/^[ \t]*(?:[-*+]|\d+[.)])[ \t]+/mu', '', $text) ?? $text;
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\n{2,}/u', "\n", $text) ?? $text;

        return trim($text);
    }
}
