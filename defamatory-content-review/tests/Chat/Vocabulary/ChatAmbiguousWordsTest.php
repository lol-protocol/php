<?php

namespace Tests\Chat\Vocabulary;

use DefamatoryContentReview\Chat\ChatLineReviewer;
use DefamatoryContentReview\DefamatoryContentReviewer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Paths;

/**
 * Una entrada `'ambiguous' => true` de un diccionario de idioma es casi
 * siempre la palabra cotidiana («huevos», «un vaso»): el chat la ignora,
 * pero validateName() sigue marcándola.
 */
class ChatAmbiguousWordsTest extends TestCase
{
    /** @return array<string,array{string,string}> */
    public static function everydayLines(): array
    {
        return [
            'ruso: huevos y pan' => ['rus', 'Купи яйца и хлеб'],
            'tagalo: leche flan' => ['tgl', 'Gusto ko ng leche flan'],
            'hebreo: un vaso de agua' => ['heb', 'כוס מים'],
            'inglés: butt of the joke' => ['eng', 'He was the butt of the joke'],
        ];
    }

    #[DataProvider('everydayLines')]
    public function testEverydayLineIsApproved(string $lang, string $line): void
    {
        $this->assertSame('approve', ChatLineReviewer::create(Paths::config(), $lang)->review($line)->getDecision());
    }

    public function testRealInsultNextToAnAmbiguousWordStillRejects(): void
    {
        $result = ChatLineReviewer::create(Paths::config(), 'rus')->review('Купи яйца, мудак');

        $this->assertSame('reject', $result->getDecision());
    }

    public function testNamesStillFlagTheAmbiguousWord(): void
    {
        $reviewer = DefamatoryContentReviewer::create(Paths::config(), 'rus');

        $this->assertFalse($reviewer->validateName('яйца')->isValid());
    }
}
