<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Qué respaldos se borran, cuáles no se tocan y cuándo avisa de uno muy chico; ver RespaldoDeLaBaseTest.
 */
final class RespaldoRetencionTest extends RespaldoTestCase
{
    public function testBorraLosRespaldosDeEstaBaseDeMasDeLosDiasQueSeConservan(): void
    {
        $base = self::conexion()['nombre'];
        $ahora = new DateTimeImmutable('2026-10-14 03:15:00', new DateTimeZone('UTC'));
        $viejo = $this->nombre($base, '2026-09-20 03:00:00');         // 24 dias
        $justoFuera = $this->nombre($base, '2026-09-30 03:14:59');    // 14 dias y 1 segundo
        $justoDentro = $this->nombre($base, '2026-09-30 03:15:01');   // 13 dias y 23 horas
        $reciente = $this->nombre($base, '2026-10-13 03:00:00');
        foreach ([$viejo, $justoFuera, $justoDentro, $reciente] as $nombre) {
            $this->dejar($nombre, str_repeat('x', 100));
        }

        $resultado = $this->respaldo(14)->respaldar($ahora);

        self::assertEqualsCanonicalizing([$viejo, $justoFuera], $resultado['eliminados']);
        self::assertEqualsCanonicalizing(
            [$justoDentro, $reciente, basename($resultado['archivo'])],
            $this->archivos()
        );
    }

    public function testNoTocaLoQueNoEsUnRespaldoDeEstaBase(): void
    {
        $base = self::conexion()['nombre'];
        $ahora = new DateTimeImmutable('2026-10-14 03:15:00', new DateTimeZone('UTC'));
        $ajenos = [
            $this->nombre('otra_base', '2020-01-01 00:00:00'),             // respaldo de otra base, viejisimo
            $base . '_copia-20200101-000000.dump',                          // el nombre empieza igual pero es otra cosa
            $base . '-20200101-000000.dump.bak',                            // otra extension
            $base . '-2020-01-01.dump',                                     // otro formato de fecha
            'notas.txt',
        ];
        foreach ($ajenos as $nombre) {
            $this->dejar($nombre);
        }
        // Un enlace con nombre de respaldo viejo: no se sigue ni se borra.
        $destino = $this->dejar('destino-del-enlace.txt', 'no me borres');
        symlink($destino, $this->carpeta . '/' . $this->nombre($base, '2020-02-02 00:00:00'));

        $resultado = $this->respaldo(14)->respaldar($ahora);

        self::assertSame([], $resultado['eliminados']);
        foreach ($ajenos as $nombre) {
            self::assertFileExists($this->carpeta . '/' . $nombre, $nombre);
        }
        self::assertFileExists($destino);
        self::assertTrue(is_link($this->carpeta . '/' . $this->nombre($base, '2020-02-02 00:00:00')));
    }

    public function testBorraUnParcialAbandonadoPeroNoUnoReciente(): void
    {
        $base = self::conexion()['nombre'];
        $abandonado = $this->dejar($this->nombre($base, '2026-10-01 00:00:00') . '.parcial');
        touch($abandonado, time() - 3 * 86_400);
        $enCurso = $this->dejar($this->nombre($base, '2026-10-13 00:00:00') . '.parcial');   // recien tocado: otra corrida podria estar escribiendolo

        $resultado = $this->respaldo()->respaldar(new DateTimeImmutable('now', new DateTimeZone('UTC')));

        self::assertSame([basename($abandonado)], $resultado['eliminados']);
        self::assertFileDoesNotExist($abandonado);
        self::assertFileExists($enCurso);
    }

    public function testUnRespaldoMuchoMasChicoQueElAnteriorPideAtencion(): void
    {
        $base = self::conexion()['nombre'];
        $anterior = $this->dejar($this->nombre($base, '2026-10-13 03:00:00'));
        $f = fopen($anterior, 'r+');
        self::assertNotFalse($f);
        ftruncate($f, 500_000_000);   // un archivo "de 500 MB" (disperso: no ocupa lugar)
        fclose($f);

        $resultado = $this->respaldo()->respaldar(new DateTimeImmutable('2026-10-14 03:00:00', new DateTimeZone('UTC')));

        self::assertCount(1, $resultado['advertencias']);
        self::assertStringContainsString('menos de la mitad', $resultado['advertencias'][0]);
        self::assertStringContainsString(basename($anterior), $resultado['advertencias'][0]);
    }

    public function testUnRespaldoDeTamanioParecidoNoAdvierteNada(): void
    {
        $base = self::conexion()['nombre'];
        $primero = $this->respaldo()->respaldar(new DateTimeImmutable('2026-10-13 03:00:00', new DateTimeZone('UTC')));
        self::assertSame([], $primero['advertencias'], 'el primero no tiene con que compararse');

        $segundo = $this->respaldo()->respaldar(new DateTimeImmutable('2026-10-14 03:00:00', new DateTimeZone('UTC')));

        self::assertSame([], $segundo['advertencias']);
        self::assertCount(2, $this->archivos());
        self::assertNotSame('', $base);
    }
}
