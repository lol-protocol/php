<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Acceso\ComprobadorDeAcceso;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El comprobador de acceso, de dos maneras: con una funcion que contesta lo que cada test necesita
 * (sin red), y por HTTP de verdad contra un php -S local que hace de panel protegido, abierto, a
 * medias o con redireccion, y el comando bin/comprobar_acceso.php corrido en otro proceso.
 */
final class ComprobadorDeAccesoTest extends TestCase
{
    /**
     * @param array<string, int|null> $estados estado por URL; el resto contesta $porDefecto
     */
    private static function comprobador(array $estados, ?int $porDefecto, ?string $destino = null): ComprobadorDeAcceso
    {
        return new ComprobadorDeAcceso(static function (string $url) use ($estados, $porDefecto, $destino): array {
            $estado = array_key_exists($url, $estados) ? $estados[$url] : $porDefecto;

            return ['estado' => $estado, 'destino' => $destino, 'error' => $estado === null ? 'sin conexion' : null];
        });
    }

    public function testTodasLasPantallasConCredencialesPedidasEstanProtegidas(): void
    {
        foreach ([401, 403] as $estado) {
            $informe = self::comprobador([], $estado)->comprobar('https://panel.ejemplo.com');

            self::assertSame(ComprobadorDeAcceso::PROTEGIDO, $informe['resultado'], (string) $estado);
            self::assertCount(count(ComprobadorDeAcceso::RUTAS), $informe['pantallas']);
        }
    }

    public function testUnaSolaPantallaQueContestaBastaParaDecirQueEstaAbierto(): void
    {
        $informe = self::comprobador(['https://panel.ejemplo.com/?page=clientes' => 200], 401)->comprobar('https://panel.ejemplo.com');

        self::assertSame(ComprobadorDeAcceso::ABIERTO, $informe['resultado']);
        $abiertas = array_values(array_filter($informe['pantallas'], static fn (array $p): bool => $p['veredicto'] === ComprobadorDeAcceso::ABIERTO));
        self::assertCount(1, $abiertas);
        self::assertSame('/?page=clientes', $abiertas[0]['ruta']);
    }

    public function testAbiertoGanaSobreInconcluso(): void
    {
        $informe = self::comprobador(['https://panel.ejemplo.com/' => 200], 502)->comprobar('https://panel.ejemplo.com');

        self::assertSame(ComprobadorDeAcceso::ABIERTO, $informe['resultado']);
    }

    /** @return iterable<string, array{int|null}> */
    public static function respuestasQueNoPruebanNada(): iterable
    {
        yield 'redireccion' => [301];
        yield 'no encontrada' => [404];
        yield 'error del servidor' => [502];
        yield 'sin conexion' => [null];
    }

    #[DataProvider('respuestasQueNoPruebanNada')]
    public function testUnaRespuestaQueNoEsNiProtegidaNiAbiertaDejaElResultadoInconcluso(?int $estado): void
    {
        $informe = self::comprobador([], $estado, 'https://panel.ejemplo.com/')->comprobar('https://panel.ejemplo.com');

        self::assertSame(ComprobadorDeAcceso::INCONCLUSO, $informe['resultado']);
        self::assertNotNull($informe['pantallas'][0]['detalle']);
    }

    public function testUnaRedireccionDiceAdondeVa(): void
    {
        $informe = self::comprobador([], 301, 'https://panel.ejemplo.com/')->comprobar('http://panel.ejemplo.com');

        self::assertStringContainsString('redirige a https://panel.ejemplo.com/', (string) $informe['pantallas'][0]['detalle']);
    }

    public function testUnaPantallaProtegidaYOtraInconclusaNoSeDanPorProtegidas(): void
    {
        $informe = self::comprobador(['https://panel.ejemplo.com/' => 401], 404)->comprobar('https://panel.ejemplo.com');

        self::assertSame(ComprobadorDeAcceso::INCONCLUSO, $informe['resultado']);
    }

    /** @return iterable<string, array{string, string}> */
    public static function direcciones(): iterable
    {
        yield 'sin barra final' => ['https://panel.ejemplo.com', 'https://panel.ejemplo.com'];
        yield 'con barra final' => ['https://panel.ejemplo.com/', 'https://panel.ejemplo.com'];
        yield 'con espacios' => ["  https://panel.ejemplo.com/ \n", 'https://panel.ejemplo.com'];
        yield 'mayusculas en el esquema' => ['HTTPS://panel.ejemplo.com', 'https://panel.ejemplo.com'];
        yield 'con puerto' => ['http://127.0.0.1:8000/', 'http://127.0.0.1:8000'];
        yield 'colgado de una ruta' => ['https://ejemplo.com/panel/', 'https://ejemplo.com/panel'];
    }

    #[DataProvider('direcciones')]
    public function testNormalizaLaDireccion(string $entrada, string $esperada): void
    {
        self::assertSame($esperada, ComprobadorDeAcceso::normalizar($entrada));
    }

    public function testLasPantallasSeAgreganDespuesDeLaRutaDelPanel(): void
    {
        $pedidas = [];
        $comprobador = new ComprobadorDeAcceso(static function (string $url) use (&$pedidas): array {
            $pedidas[] = $url;

            return ['estado' => 401, 'destino' => null, 'error' => null];
        });

        $comprobador->comprobar('https://ejemplo.com/panel/');

        self::assertSame('https://ejemplo.com/panel/', $pedidas[0]);
        self::assertContains('https://ejemplo.com/panel/?page=clientes', $pedidas);
    }

    /** @return iterable<string, array{string}> */
    public static function direccionesInvalidas(): iterable
    {
        yield 'vacia' => [''];
        yield 'sin esquema' => ['panel.ejemplo.com'];
        yield 'otro esquema' => ['ftp://panel.ejemplo.com'];
        yield 'file' => ['file:///etc/passwd'];
        yield 'sin servidor' => ['https://'];
        yield 'con consulta' => ['https://panel.ejemplo.com/?page=clientes'];
        yield 'con fragmento' => ['https://panel.ejemplo.com/#x'];
        yield 'con usuario y clave' => ['https://usuario:clave@panel.ejemplo.com'];
    }

    #[DataProvider('direccionesInvalidas')]
    public function testRechazaLasDireccionesQueNoSonUnPanel(string $entrada): void
    {
        $this->expectException(InvalidArgumentException::class);

        ComprobadorDeAcceso::normalizar($entrada);
    }
}
