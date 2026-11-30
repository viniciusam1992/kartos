<?php

use Illuminate\Support\Str;

if (! function_exists('js_quote')) {
    /**
     * Escape a string for safe use inside a single-quoted JavaScript
     * string literal embedded in an HTML attribute.
     */
    function js_quote(?string $value): string
    {
        return Str::of((string) $value)
            ->replace('\\', '\\\\')
            ->replace("'", "\\'")
            ->replace("\r", '\\r')
            ->replace("\n", '\\n')
            ->__toString();
    }
}