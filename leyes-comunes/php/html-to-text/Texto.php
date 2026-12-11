<?php
declare(strict_types=1);

// Whitespace: collapsing and tidying the final text.

trait Texto
{
    private static function collapse(string $text): string
    {
        return preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? $text;
    }

    private static function tidy(string $text): string
    {
        $text = preg_replace('/[ \t\r\f\v\x{00A0}]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/ *\n */', "\n", $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;
        return trim($text);
    }
}
