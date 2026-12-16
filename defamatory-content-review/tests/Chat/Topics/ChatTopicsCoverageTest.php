<?php

namespace Tests\Chat\Topics;

use DefamatoryContentReview\Chat\ChatLineReviewer;
use DefamatoryContentReview\Dictionary\WordSegmenter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Paths;

/**
 * Los 33 idiomas tienen lista de temas de chat (config/chat-topics/) y cada
 * una detecta una línea sexual, una amenaza, y deja pasar una línea cotidiana.
 */
class ChatTopicsCoverageTest extends TestCase
{
    /** @return array<string,array{string,array<int,string>}> */
    public static function lines(): array
    {
        $cases = [];
        foreach (require Paths::fixture('chat-lines-coverage.php') as $lang => $set) {
            $cases[$lang] = [$lang, $set];
        }

        return $cases;
    }

    public function testEveryLanguageHasATopicsFile(): void
    {
        $languages = array_keys(require Paths::config() . '/supported-languages.php');
        $withTopics = array_map(fn(string $f): string => basename($f, '.php'), glob(Paths::config() . '/chat-topics/*.php'));

        $this->assertSame([], array_values(array_diff($languages, $withTopics)), 'Idiomas sin config/chat-topics/.');
    }

    /** @param array<int,string> $set */
    #[DataProvider('lines')]
    public function testSexualThreatAndEverydayLines(string $lang, array $set): void
    {
        if (in_array($lang, ['jpn', 'yue', 'tha'], true) && !WordSegmenter::available()) {
            $this->markTestSkipped('Frases sin espacios: hace falta la extensión intl (ver WordSegmenter).');
        }
        [$sexual, $threat, $everyday] = $set;
        $reviewer = ChatLineReviewer::create(Paths::config(), $lang);

        $this->assertNotSame('approve', $reviewer->review($sexual)->getDecision(), "«{$sexual}» ({$lang}) debería censurarse.");
        $this->assertSame('reject', $reviewer->review($threat)->getDecision(), "«{$threat}» ({$lang}) debería bloquearse.");
        $this->assertSame('approve', $reviewer->review($everyday)->getDecision(), "«{$everyday}» ({$lang}) es una línea normal.");
    }
}
