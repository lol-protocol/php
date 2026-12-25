<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Vista\View;
use PHPUnit\Framework\TestCase;
use Throwable;

final class ViewTest extends TestCase
{
    /** Una vista que falla a la mitad dejaba lo que ya habia escrito delante de la pagina de error. */
    public function testSiUnaVistaFallaNoQuedaMediaPantalla(): void
    {
        $nivel = ob_get_level();
        ob_start();
        $error = null;
        $registros = (static function (): \Generator {
            throw new \RuntimeException('la lista fallo a la mitad');
            yield; // @phpstan-ignore deadCode.unreachable
        })();
        try {
            View::render('auditoria/historial', ['registros' => $registros]);
        } catch (Throwable $e) {
            $error = $e;
        }
        $nivelAlFallar = ob_get_level();
        $salida = (string) ob_get_clean();

        self::assertSame('la lista fallo a la mitad', $error?->getMessage());
        self::assertSame($nivel + 1, $nivelAlFallar, 'cierra solo los buffers que abrio');
        self::assertSame('', $salida);
    }
}
