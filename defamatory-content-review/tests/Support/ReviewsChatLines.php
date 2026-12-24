<?php

namespace Tests\Support;

use DefamatoryContentReview\Chat\ChatLineResult;
use DefamatoryContentReview\Chat\ChatLineReviewer;

/** Revisar una línea de chat con la configuración real y comprobar qué decidió o qué encontró. */
trait ReviewsChatLines
{
    private static function reviewLine(string $line, string $language = 'spa', string $topics = 'chat-topics'): ChatLineResult
    {
        return ChatLineReviewer::create(Paths::config(), $language, $topics)->review($line);
    }

    private function assertDecision(string $decision, string $line, string $language = 'spa'): void
    {
        $this->assertSame($decision, self::reviewLine($line, $language)->getDecision(), $line);
    }

    /** @param string $original la etiqueta o el término del diccionario, no lo escrito en la línea */
    private function assertMatchFound(string $original, ChatLineResult $result, string $message = ''): void
    {
        $this->assertContains($original, array_column($result->getMatches(), 'original'), $message);
    }
}
