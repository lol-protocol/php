<?php

namespace Tests\Support;

use DefamatoryContentReview\Http\ModerationEndpoint;

/** Lo que comparten las pruebas de los cortes de `LongText`: la decisión del endpoint y un relleno inocente. */
trait LongTextHelpers
{
    private function decide(string $text): string
    {
        return (new ModerationEndpoint(Paths::config()))->handle('POST', (string) json_encode(['text' => $text]))['body']['decision'];
    }

    /** Relleno inocente de $length caracteres que termina en $space. */
    private static function endingAt(int $length, string $space): string
    {
        $text = '';
        while (mb_strlen($text) + 5 <= $length - 1) {
            $text .= 'casa' . $space;
        }

        return $text . str_repeat('a', $length - mb_strlen($text) - 1) . $space;
    }
}
