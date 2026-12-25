<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PhoneDirectory\Parser\ParserEvaluation;

/**
 * Keeps the parser's results on tests/fixtures/parser-evaluation.json from changing silently: every case
 * without 'falla_conocida' must come out exactly as written, and every case with it must still fail, so a
 * fix that makes one pass has to remove its mark (and bin/evaluate-parser.php shows the gain).
 */
class ParserEvaluationTest extends TestCase
{
    use TemporaryFiles;

    private const SET = __DIR__ . '/../fixtures/parser-evaluation.json';

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function cases(): iterable
    {
        foreach (ParserEvaluation::fromFile(self::SET)->cases() as $case) {
            yield $case['id'] => [$case];
        }
    }

    /** @param array<string, mixed> $case */
    #[DataProvider('cases')]
    public function testCaseBehavesAsTheSetSays(array $case): void
    {
        $result = ParserEvaluation::evaluate($case);

        if ($result['knownFailure'] === null) {
            $this->assertSame($result['expected'], $result['actual'], "{$result['id']}: el parser no da lo esperado");
            if ($result['expectedLanguage'] !== null) {
                $this->assertSame($result['expectedLanguage'], $result['detectedLanguage'], "{$result['id']}: idioma detectado");
            }
            return;
        }

        $this->assertFalse(
            $result['passes'],
            "{$result['id']} ya sale bien: quítale 'falla_conocida' en tests/fixtures/parser-evaluation.json"
        );
    }

    public function testEveryKnownFailureSaysWhyAndHasACategory(): void
    {
        // Collected rather than asserted one by one, so the test still checks something with no known failure left.
        $incomplete = [];
        foreach (ParserEvaluation::fromFile(self::SET)->cases() as $case) {
            if (isset($case['falla_conocida'])
                && (trim($case['falla_conocida']) === '' || empty($case['categoria']))) {
                $incomplete[] = $case['id'];
            }
        }

        $this->assertSame([], $incomplete, "falta el motivo o la 'categoria' de estas fallas conocidas");
    }

    public function testCaseIdsAreUnique(): void
    {
        $ids = array_column(ParserEvaluation::fromFile(self::SET)->cases(), 'id');

        $this->assertSame(array_values(array_unique($ids)), $ids);
    }

    /** The figures bin/evaluate-parser.php prints: one good case, one that breaks, a known failure, a fixed one still marked and a wrong language. */
    public function testTheTotalsCountWhatPassesAndWhatNobodyExpected(): void
    {
        $text = "SMITH, John\n12 Main Street";
        $right = ['tipo' => 'natural', 'nombre' => 'SMITH, John', 'calle' => '12 Main Street', 'telefono' => null];
        $wrong = ['nombre' => 'SMITH, Jane'] + $right;
        $file = $this->temporaryFile(json_encode(['casos' => [
            ['id' => 'good', 'idioma' => 'en', 'entrada' => $text, 'esperado' => [$right]],
            ['id' => 'broken', 'idioma' => 'en', 'entrada' => $text, 'esperado' => [$wrong]],
            ['id' => 'known', 'idioma' => 'en', 'entrada' => $text, 'esperado' => [$wrong], 'falla_conocida' => 'x'],
            ['id' => 'fixed', 'idioma' => 'en', 'entrada' => $text, 'esperado' => [$right], 'falla_conocida' => 'x'],
            ['id' => 'language', 'idioma' => null, 'entrada' => $text, 'esperado' => [$right], 'idioma_detectado' => 'es'],
            ['id' => 'error', 'idioma' => 'en', 'entrada' => 'SMITH, John', 'esperado' => []],
        ]], JSON_THROW_ON_ERROR));

        $run = ParserEvaluation::fromFile($file)->run();

        $this->assertSame(
            ['good' => true, 'broken' => false, 'known' => false, 'fixed' => true, 'language' => false, 'error' => true],
            array_column($run['results'], 'passes', 'id')
        );
        $this->assertSame([
            'cases' => 6, 'passing' => 3, 'knownFailures' => 1, 'unexpected' => 3,
            'expectedRows' => 5, 'producedRows' => 5, 'correctRows' => 3, 'parseErrors' => 1,
        ], $run['totals']);
    }
}
