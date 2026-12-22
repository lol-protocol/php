<?php

declare(strict_types=1);

namespace Tests\App\Support;

/** El registro de URLs: cuenta por forma y por destino, no guarda datos de personas y resume los días pedidos. */
final class RegistroDeUrlsCuentaTest extends PruebaDeRegistroDeUrls
{

    public function testCuentaPorFormaYPorDestino(): void
    {
        $registro = $this->registro();
        foreach (['/6128473999/', '/6128473998/', '/6128473997/'] as $uri) {
            $registro->registrar(404, $uri);
        }
        $registro->registrar(404, '/wp-login.php');
        $registro->registrar(301, '/6128473105', '/6128473105/');
        $registro->registrar(301, '/cart/', '/c/', self::CONOCIDAS);
        $registro->registrar(301, '/cart/', '/c/', self::CONOCIDAS);
        $registro->registrar(301, '/582399/', '/582317/');

        $this->assertSame([
            ['estado' => 404, 'forma' => '/#10/', 'destino' => '-', 'total' => 3],
            ['estado' => 301, 'forma' => '/cart/', 'destino' => '/c/', 'total' => 2],
            ['estado' => 301, 'forma' => '/#10', 'destino' => '/#10/', 'total' => 1],
            ['estado' => 301, 'forma' => '/#6/', 'destino' => '/#6/', 'total' => 1],
            ['estado' => 404, 'forma' => '/*.php', 'destino' => '-', 'total' => 1],
        ], $this->registro()->resumen(1));
    }

    public function testElArchivoNoGuardaLaRutaNiLaQueryNiNingunDatoDePersona(): void
    {
        $this->registro()->registrar(404, '/b/10/maria%20garcia/?token=secreto&email=a@b.c');

        $contenido = (string)file_get_contents($this->dir . '/urls-2025-10-31.tsv');
        $this->assertSame("404\t/b/#2/?/\t-\n", $contenido);
    }

    public function testElResumenAbarcaLosDiasPedidos(): void
    {
        $registro = $this->registro();
        $registro->registrar(404, '/hoy/');
        $this->ahora -= 86400;
        $registro->registrar(404, '/ayer/');
        $this->ahora -= 86400 * 5;
        $registro->registrar(404, '/hace-seis-dias/');
        $this->ahora += 86400 * 6;

        $this->assertSame(['/aaa/'], array_column($this->registro()->resumen(1), 'forma'), 'today only');
        $this->assertSame(['/a4+/', '/aaa/'], array_column($this->registro()->resumen(2), 'forma'), 'today and yesterday');
        $this->assertSame(['/?/', '/a4+/', '/aaa/'], array_column($this->registro()->resumen(7), 'forma'), 'a week');
        $this->assertSame(2, count($this->registro()->resumen(6)), 'six days back does not reach the sixth day before today');
    }
}
