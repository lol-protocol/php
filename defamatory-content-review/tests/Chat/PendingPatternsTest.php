<?php

namespace Tests\Chat;

use DefamatoryContentReview\Chat\ChatLineReviewer;
use DefamatoryContentReview\Chat\ChatPatternMatcher;
use DefamatoryContentReview\Chat\ChatTopics;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Patrones escritos y a la espera de revisión nativa (`'enabled' => false`): se listan en la planilla, no se aplican,
 * y funcionan en cuanto se les quita esa clave. Hoy son las acusaciones de delito del neerlandés y del polaco.
 */
class PendingPatternsTest extends TestCase
{
    private const CONFIG_DIR = __DIR__ . '/../../config';

    /** @return array<string,mixed> */
    private static function topics(string $code): array
    {
        return require self::CONFIG_DIR . "/chat-topics/{$code}.php";
    }

    /** @return list<array<string,mixed>> */
    private static function pending(string $code): array
    {
        return array_values(array_filter(self::topics($code)['patterns'], static fn(array $p): bool => ($p['enabled'] ?? true) === false));
    }

    public function testADisabledPatternIsNotApplied(): void
    {
        $config = ['patterns' => [
            ['pattern' => '\bfoo\b', 'riskType' => 'difamatorio', 'severity' => 'medium', 'label' => 'activo'],
            ['pattern' => '\bbar\b', 'riskType' => 'difamatorio', 'severity' => 'medium', 'label' => 'apagado', 'enabled' => false],
        ]];
        $topics = new ChatTopics($config, 'spa');

        $this->assertSame(['activo'], array_column($topics->patterns(), 'label'));
        $this->assertSame([], ChatPatternMatcher::find('bar', $topics->patterns()));
        $this->assertCount(1, ChatPatternMatcher::find('foo', $topics->patterns()));
    }

    /** @return array<string,array{string,string,bool}> idioma, línea, si el patrón la reconoce una vez activado */
    public static function lines(): array
    {
        return [
            'nld: robo' => ['nld', 'Jan heeft het geld gestolen', true],
            'nld: condena' => ['nld', 'Hij werd veroordeeld voor fraude', true],
            'nld: cárcel' => ['nld', 'Hij zit in de gevangenis', true],
            'nld: apelativo' => ['nld', 'Zij is een oplichter', true],
            'nld: inocente 1' => ['nld', 'Hij heeft een boek gelezen', false],
            'nld: inocente 2' => ['nld', 'Het huis werd verkocht', false],
            'pol: robo' => ['pol', 'On ukradł pieniądze', true],
            'pol: condena' => ['pol', 'Został skazany na dwa lata', true],
            'pol: apelativo' => ['pol', 'Jan jest oszustem', true],
            'pol: plural' => ['pol', 'To są złodzieje', true],
            'pol: inocente 1' => ['pol', 'On kupił chleb', false],
            'pol: inocente 2' => ['pol', 'Ona jest nauczycielką', false],
        ];
    }

    #[DataProvider('lines')]
    public function testOnceEnabledTheyRecogniseAccusationsAndLeaveInnocentLinesAlone(string $code, string $line, bool $matches): void
    {
        $enabled = array_map(static fn(array $p): array => array_diff_key($p, ['enabled' => 1]), self::pending($code));

        $this->assertSame($matches, ChatPatternMatcher::find($line, $enabled) !== []);
    }

    #[DataProvider('lines')]
    public function testWhileTheyAreOffTheChatSaysNothingAboutThem(string $code, string $line): void
    {
        $matches = ChatLineReviewer::create(self::CONFIG_DIR, $code)->review($line)->getMatches();

        $this->assertSame([], array_filter($matches, static fn(array $m): bool => ($m['category'] ?? '') === 'patterns' && ($m['riskType'] ?? '') === 'difamatorio'));
    }

    /** Solo delitos y condenas: nada de salud, orientación sexual, religión ni origen sin un hablante que lo revise. */
    public function testThePendingOnesAreOnlyAboutCrimes(): void
    {
        foreach (['nld', 'pol'] as $code) {
            $pending = self::pending($code);
            $this->assertCount(3, $pending, $code);
            foreach ($pending as $pattern) {
                $this->assertSame('difamatorio', $pattern['riskType'], $code);
                $this->assertSame('medium', $pattern['severity'], $code . ': a review, never a block');
                $this->assertMatchesRegularExpression('/misdrijf|przest/u', $pattern['label'], $code);
            }
        }
    }
}
