<?php

namespace Tests\Chat\Vocabulary;

use DefamatoryContentReview\DefamatoryContentReviewer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Paths;
use Tests\Support\ReviewsChatLines;

/**
 * Una entrada `'ambiguous' => true` de un diccionario de idioma es casi
 * siempre la palabra cotidiana («huevos», «un vaso»): el chat la ignora,
 * pero validateName() sigue marcándola.
 */
class ChatAmbiguousWordsTest extends TestCase
{
    use ReviewsChatLines;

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
        $this->assertDecision('approve', $line, $lang);
    }

    public function testRealInsultNextToAnAmbiguousWordStillRejects(): void
    {
        $result = self::reviewLine('Купи яйца, мудак', 'rus');

        $this->assertSame('reject', $result->getDecision());
    }

    public function testNamesStillFlagTheAmbiguousWord(): void
    {
        $reviewer = DefamatoryContentReviewer::create(Paths::config(), 'rus');

        $this->assertFalse($reviewer->validateName('яйца')->isValid());
    }
}
