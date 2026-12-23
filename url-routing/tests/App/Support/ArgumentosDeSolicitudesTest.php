<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Cli\Solicitudes\Argumentos;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** El número de la solicitud es el de --ver, --atender o --rechazar, venga lo que venga después. */
final class ArgumentosDeSolicitudesTest extends TestCase
{
    /** @return array<string, array{0: list<string>, 1: string}> */
    public static function lineas(): array
    {
        return [
            'meses después' => [['--atender=5', '--meses=3'], 'atender'],
            'meses antes' => [['--meses=3', '--atender=5'], 'atender'],
            'con nota y meses' => [['--rechazar=5', '--meses=3', '--nota=no'], 'rechazar'],
            'ver' => [['--ver=5', '--meses=3'], 'ver'],
        ];
    }

    /** @param list<string> $opciones */
    #[DataProvider('lineas')]
    public function testMesesNuncaCambiaElNumeroDeLaSolicitud(array $opciones, string $accion): void
    {
        $leido = Argumentos::leer(['solicitudes.php', ...$opciones]);

        $this->assertInstanceOf(Argumentos::class, $leido);
        $this->assertSame([$accion, 5, 3], [$leido->accion, $leido->numero, $leido->meses]);
    }
}
