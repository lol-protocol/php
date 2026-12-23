<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Rutas\SitemapEstado;
use Tests\Support\PruebaDeSitemapEstado;

/**
 * SitemapEstado: a folder that cannot be written gives no date and says why only once.
 */
class SitemapEstadoCarpetaTest extends PruebaDeSitemapEstado
{
    public function testAFolderThatCannotBeWrittenGivesNoDateRatherThanAFalseOne(): void
    {
        file_put_contents($this->dir, 'a file where the folder should be');
        $estado = new SitemapEstado($this->dir . '/sub', fn(): int => $this->ahora);

        $this->assertNull($estado->registrar('https://conce.com/sitemap.xml', '<a/>'));
        $this->assertNull($estado->desde('https://conce.com/sitemap.xml'));

        unlink($this->dir);
    }

    public function testAFolderThatCannotBeWrittenGivesNoDateAndSaysWhyOnce(): void
    {
        $avisos = [];
        $estado = new SitemapEstado(
            '/proc/no-se-puede-escribir/aqui',
            fn(): int => $this->ahora,
            function (string $mensaje, array $contexto) use (&$avisos): void {
                $avisos[] = [$mensaje, $contexto];
            }
        );

        $this->assertNull($estado->registrar('https://conce.com/sitemap/10/1.xml', '<a/>'), 'no date is better than a false one');
        $this->assertNull($estado->registrar('https://conce.com/sitemap/10/2.xml', '<b/>'));

        $this->assertCount(1, $avisos, 'one line in the log, not one per file of the index');
        $this->assertSame('sitemap sin fechas: no se pudo crear la carpeta', $avisos[0][0]);
        $this->assertSame('/proc/no-se-puede-escribir/aqui', $avisos[0][1]['dir']);
    }

    public function testAnUnwritableFolderStaysSilentWhenNobodyListens(): void
    {
        $estado = new SitemapEstado('/proc/no-se-puede-escribir/aqui');

        $this->assertNull($estado->registrar('https://conce.com/sitemap/10/1.xml', '<a/>'));
    }
}
