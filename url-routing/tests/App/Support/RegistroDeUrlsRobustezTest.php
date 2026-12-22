<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Rutas\RegistroDeUrls;

/** El registro de URLs: un día de inundación no llena el disco, borra solo lo viejo y nada rompe al sitio. */
final class RegistroDeUrlsRobustezTest extends PruebaDeRegistroDeUrls
{

    public function testUnDiaDeInundacionNoLlenaElDisco(): void
    {
        $archivo = $this->dir . '/urls-2025-10-31.tsv';
        mkdir($this->dir, 0700, true);
        file_put_contents($archivo, str_repeat('x', RegistroDeUrls::MAX_BYTES_POR_DIA));

        $motivo = $this->registro()->registrar(404, '/otra/');

        $this->assertSame(RegistroDeUrls::MAX_BYTES_POR_DIA, filesize($archivo), 'the day file stopped growing');
        $this->assertStringContainsString('tope', (string)$motivo, 'and the caller is told why');
    }

    public function testAlEmpezarUnDiaSeBorranLosArchivosViejosYSoloLosSuyos(): void
    {
        mkdir($this->dir, 0700, true);
        $viejo = $this->dir . '/urls-2025-08-01.tsv';
        $reciente = $this->dir . '/urls-2025-10-20.tsv';
        $ajeno = $this->dir . '/notas-2025-08-01.txt';
        $otroNombre = $this->dir . '/urls-viejo.tsv';
        foreach ([$viejo, $reciente, $ajeno, $otroNombre] as $f) {
            file_put_contents($f, "404\t/x/\t-\n");
        }

        $this->registro()->registrar(404, '/nuevo/');

        $this->assertFileDoesNotExist($viejo, 'older than ' . RegistroDeUrls::DIAS_QUE_SE_GUARDAN . ' days');
        $this->assertFileExists($reciente);
        $this->assertFileExists($ajeno, 'not one of its files');
        $this->assertFileExists($otroNombre, 'not named like one of its files');
    }

    public function testUnaLineaMedioEscritaSeIgnora(): void
    {
        mkdir($this->dir, 0700, true);
        file_put_contents($this->dir . '/urls-2025-10-31.tsv', "404\t/a4+/\t-\n404\t/media");

        $this->assertSame([['estado' => 404, 'forma' => '/a4+/', 'destino' => '-', 'total' => 1]], $this->registro()->resumen(1));
    }

    public function testApagadoNoHaceNada(): void
    {
        $registro = new RegistroDeUrls(null);
        $this->assertNull($registro->registrar(404, '/x/'), 'turned off is not a failure');

        $this->assertSame([], $registro->resumen(7));
    }

    public function testUnaCarpetaQueNoSePuedeCrearNoRompeNada(): void
    {
        file_put_contents($this->dir, 'un archivo donde iría la carpeta');
        $motivo = (new RegistroDeUrls($this->dir . '/sub'))->registrar(404, '/x/');
        unlink($this->dir);

        $this->assertStringContainsString('carpeta', (string)$motivo);
    }

    public function testUnArchivoDelDiaQueNoSePuedeEscribirDiceElMotivo(): void
    {
        // The day's file is a directory: it exists, it is not full, and nothing can be appended to it.
        mkdir($this->dir . '/urls-2025-10-31.tsv', 0700, true);

        $this->assertStringContainsString('escribir', (string)$this->registro()->registrar(404, '/x/'));
    }

    public function testRegistrarBienNoDevuelveNada(): void
    {
        $this->assertNull($this->registro()->registrar(404, '/x/'));
        $this->assertNull($this->registro()->registrar(200, '/x/'), 'a 200 is not counted, and it is not an error');
    }

    public function testLaConfiguracion(): void
    {
        putenv('URL_LOG_DIR=off');
        $apagado = RegistroDeUrls::desdeConfig();
        $apagado->registrar(404, '/x/');
        $this->assertSame([], $apagado->resumen(1));

        putenv('URL_LOG_DIR=' . $this->dir . '/');
        RegistroDeUrls::desdeConfig()->registrar(404, '/x/');
        $this->assertDirectoryExists($this->dir);
        putenv('URL_LOG_DIR');
    }
}
