<?php

namespace Tests\Chat\Evasion;

use PHPUnit\Framework\TestCase;
use Tests\Support\ReviewsChatLines;

/** Letras repetidas en el chat: «puuuuta» (3 o más: nunca legítimas) frente a «puuta» (2: pueden serlo). */
class ChatRepeatedLettersTest extends TestCase
{
    use ReviewsChatLines;

    public function testThreeOrMoreEqualLettersKeepTheFullSeverity(): void
    {
        $this->assertDecision('reject', 'puuuuta');
        $this->assertSame('reject', self::reviewLine('pusssy', 'eng')->getDecision(), 'la doble legítima de «pussy» sobrevive');
    }

    public function testTwoEqualLettersGoToReviewBecauseTheyCouldBeASurname(): void
    {
        $this->assertDecision('review', 'puuta');
        $this->assertDecision('review', 'biitch', 'eng');
    }

    public function testTheDoubleLettersOfTheInsultItselfAreKept(): void
    {
        $result = self::reviewLine('vamos a follarr');

        $this->assertSame('review', $result->getDecision());
        $this->assertTrue($result->hasContentType('sexual'));
    }

    public function testTheMatchKeepsTheTextAsWrittenAndSaysHowItWasRead(): void
    {
        $match = self::reviewLine('Eres una puuuuta')->getMatches()[0];

        $this->assertSame('puuuuta', $match['found']);
        $this->assertSame('elongated', $match['repeat']);
        $this->assertSame('doubled', self::reviewLine('puuta')->getMatches()[0]['repeat']);
    }

    public function testCensorsTheRepeatedSpelling(): void
    {
        $this->assertSame('Eres una ******* y punto', self::reviewLine('Eres una puuuuta y punto')->censored());
    }

    public function testThreatsAcceptRepeatedLettersWithFullSeverity(): void
    {
        $this->assertDecision('reject', 'te voy a mataaaar');
        $this->assertDecision('reject', 'tee voy a mataar');
        $this->assertDecision('reject', "i'll kiiiill you", 'eng');
    }

    public function testSpacedAndRepeatedLettersTogether(): void
    {
        $this->assertDecision('reject', 'p u u u t a');
    }

    public function testWordsAndSurnamesWithALegitimateDoubleLetterAreNotTouched(): void
    {
        foreach ([['vivimos en la calle', 'spa'], ['el morro', 'spa'], ['Mr Pratt', 'eng'], ['Hi Jaap', 'eng'], ['looser jeans', 'eng']] as [$line, $language]) {
            $this->assertDecision('approve', $line, $language);
        }
    }

    public function testOtherLanguagesDoNotReadRepeatedLetters(): void
    {
        $this->assertDecision('approve', 'mamma e nonno', 'ita');
    }
}
