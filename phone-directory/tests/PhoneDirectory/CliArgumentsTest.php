<?php

namespace Tests\PhoneDirectory;

/** Numeric options: the ones that are not numbers, or out of range, and the ends that are in it. */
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
            'limite of 0' => [['search', '--name=x', '--limite=0'], '--limite tiene que ser un entero de 1 o más'],
            'a negative desde' => [['search', '--name=x', '--desde=-1'], '--desde uno de 0 o más'],
            'lote of 0' => [['import', __FILE__, '--lote=0'], '--lote tiene que ser un número entero de 1 o más'],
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
        $this->assertCliRejects($args, $message);
    }

    public function testTheEndsOfARangeAreAccepted(): void
    {
        foreach (['link --sources=a,b --min-score=0', 'link --sources=a,b --min-score=1', 'search --name=x --limite=1', 'search --name=x --desde=0'] as $command) {
            [$exitCode, , $stderr] = $this->runOnDatabase($command);
            $this->assertSame(0, $exitCode, "{$command}: {$stderr}");
        }
    }

    public function testCatalogListTakesOnlyOneEndOfTheYears(): void
    {
        [, $from] = $this->runCli('catalog list --country=ES --year-from=1950');
        [, $to] = $this->runCli('catalog list --country=ES --year-to=1950');

        $this->assertStringContainsString('es_1975_national', $from);
        $this->assertStringNotContainsString('es_1930_madrid', $from);
        $this->assertStringContainsString('es_1930_madrid', $to);
        $this->assertStringNotContainsString('es_1975_national', $to);
    }
}
