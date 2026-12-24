<?php

namespace Tests\Chat;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\ReviewsChatLines;

class ChatLineReviewerTest extends TestCase
{
    use ReviewsChatLines;

    public static function flaggedLines(): array
    {
        return [
            'difamatorio' => ['spa', 'Eres un mentiroso y un idiota', 'difamatorio'],
            'sexual' => ['spa', 'Mándame nudes ahora', 'sexual'],
            'bélico' => ['spa', 'Hay que bombardear ese pueblo', 'belico'],
            'sexual eng' => ['eng', 'send me nudes', 'sexual'],
            'bélico eng' => ['eng', 'that was a genocide', 'belico'],
        ];
    }

    #[DataProvider('flaggedLines')]
    public function testDetectsEachContentType(string $language, string $line, string $type): void
    {
        $result = self::reviewLine($line, $language);

        $this->assertTrue($result->hasContentType($type), json_encode($result->toArray()));
        $this->assertTrue($result->shouldCensor());
    }

    public function testBurlescoTermsAreReportedAsBurlesco(): void
    {
        $this->assertTrue(self::reviewLine('Callate vejestorio')->hasContentType('burlesco'));
    }

    public function testCleanLineIsApproved(): void
    {
        $result = self::reviewLine('Hola, ¿cómo estás? Mañana viene la abuela');

        $this->assertSame('approve', $result->getDecision());
        $this->assertSame([], $result->getContentTypes());
        $this->assertFalse($result->shouldCensor());
    }

    public function testMentioningWarIsReportedButNotCensored(): void
    {
        $result = self::reviewLine('Mi abuelo luchó en la guerra');

        $this->assertTrue($result->hasContentType('belico'));
        $this->assertSame('approve', $result->getDecision());
        $this->assertSame('Mi abuelo luchó en la guerra', $result->censored());
    }

    public function testSeparatorsAndLeetDoNotEvadeTheFilter(): void
    {
        $this->assertTrue(self::reviewLine('p0rn0 gratis')->hasContentType('sexual'));
        $this->assertTrue(self::reviewLine('vamos a f-o-l-l-a-r')->hasContentType('sexual'));
    }

    public function testCensoredLineMasksTheOffendingWords(): void
    {
        $this->assertSame('Eres un ******', self::reviewLine('Eres un idiota')->censored());
    }

    public function testLanguageWithoutTopicListStillDetectsInsults(): void
    {
        $result = self::reviewLine('sei un idiota', 'ita');

        $this->assertTrue($result->hasContentType('difamatorio'));
    }

    public function testAmbiguousWordsOnlyCountNextToSomethingFirm(): void
    {
        $this->assertDecision('approve', 'vamos a coger el bus');
        $this->assertTrue(self::reviewLine('quiero coger, mándame nudes')->hasContentType('sexual'));
    }

    public function testATermThatIsAlsoASurnameGoesToReviewInsteadOfBlocking(): void
    {
        $result = self::reviewLine('Hi, I am John Savage', 'eng');

        $this->assertSame('review', $result->getDecision());
        $this->assertSame(['difamatorio'], $result->getContentTypes());
    }
}
