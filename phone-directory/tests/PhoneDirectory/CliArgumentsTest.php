<?php

namespace Tests\PhoneDirectory;

/** Numeric options that are not numbers. */
class CliArgumentsTest extends CliCase
{
    /** @return array<string, array{0: list<string>, 1: string}> */
    public static function badNumbers(): array
    {
        return [
            'min-score that is not a number' => [['link', '--sources=a,b', '--min-score=abc'], '--min-score debe ser un número entre 0 y 1'],
            'min-score above 1' => [['link', '--sources=a,b', '--min-score=2'], '--min-score debe ser un número entre 0 y 1'],
            'min-score below 0' => [['link', '--sources=a,b', '--min-score=-0.5'], '--min-score debe ser un número entre 0 y 1'],
            'desde that is not a number' => [['search', '--name=x', '--desde=abc'], '--desde tiene que ser un número entero'],
            'desde with a trailing newline' => [['search', '--name=x', "--desde=5\n"], '--desde tiene que ser un número entero'],
            'limite that is not a number' => [['search', '--name=x', '--limite=muchos'], '--limite tiene que ser un número entero'],
            'lote that is not a number' => [['import', __FILE__, '--lote=grande'], '--lote tiene que ser un número entero'],
            'year-from that is not a number' => [['catalog', 'list', '--year-from=abc'], '--year-from tiene que ser un número entero'],
            'year-to that is not a number' => [['catalog', 'list', '--year-to=abc'], '--year-to tiene que ser un número entero'],
        ];
    }

    /**
     * Un número mal escrito no se toma por 0: con --min-score eso enlazaría todo, y con --desde o --year-from
     * cambiaría la búsqueda sin avisar.
     *
     * @param list<string> $args
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('badNumbers')]
    public function testANumericOptionThatIsNotANumberFailsInsteadOfBecomingZero(array $args, string $message): void
    {
        [$exitCode, $stdout, $stderr] = $this->runCliArgs([...$args, "--dsn=sqlite:{$this->dbFile}"]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString($message, $stderr);
        $this->assertSame('', $stdout);
    }
}
