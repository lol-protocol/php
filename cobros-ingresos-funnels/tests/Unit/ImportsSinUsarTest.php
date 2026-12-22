<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Ningun archivo importa (`use`) un nombre que no usa. Al partir una clase es facil que los `use` de lo que se movio se queden
 * en el archivo viejo: PHP no avisa y PHPStan tampoco, y el que lee cree que esa clase depende de algo que ya no usa.
 */
final class ImportsSinUsarTest extends TestCase
{
    private const CARPETAS = ['bin', 'public', 'src', 'tests', 'views'];

    public function testNingunArchivoImportaAlgoQueNoUsa(): void
    {
        $sobran = [];
        $raiz = dirname(__DIR__, 2);
        foreach (self::CARPETAS as $carpeta) {
            $archivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$raiz}/{$carpeta}", FilesystemIterator::SKIP_DOTS));
            foreach ($archivos as $archivo) {
                if ($archivo->getExtension() === 'php') {
                    foreach (self::sinUsar((string) file_get_contents($archivo->getPathname())) as $nombre) {
                        $sobran[] = substr($archivo->getPathname(), strlen($raiz) + 1) . ": {$nombre}";
                    }
                }
            }
        }
        sort($sobran);

        self::assertSame([], $sobran, 'Quita estos `use`, o usa lo que importan.');
    }

    public function testDetectaUnImportSinUsarYRespetaElQueSeUsa(): void
    {
        $codigo = "<?php\n\nuse App\\A;\nuse App\\B;\nuse App\\C as D;\nuse function App\\f;\n\nB::x(new D(), f());\n\$A = 1;\n";

        self::assertSame(['A'], self::sinUsar($codigo), 'una variable $A no cuenta como uso de la clase A');
    }

    /** @return list<string> los nombres importados que no aparecen en el resto del archivo (un comentario cuenta como uso) */
    private static function sinUsar(string $codigo): array
    {
        preg_match_all('/^use (?:function |const )?([\w\\\\]+?)(?: as (\w+))?;$/m', $codigo, $imports, PREG_SET_ORDER);
        $resto = preg_replace('/^use .*;$/m', '', $codigo);
        $sobran = [];
        foreach ($imports as $import) {
            $partes = explode('\\', $import[1]);
            $nombre = $import[2] ?? end($partes);
            if (preg_match('/(?<![\w$>])' . $nombre . '\b/', (string) $resto) !== 1) {
                $sobran[] = $nombre;
            }
        }

        return $sobran;
    }
}
