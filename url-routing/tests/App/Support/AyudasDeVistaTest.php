<?php

declare(strict_types=1);

namespace Tests\App\Support;

use PHPUnit\Framework\TestCase;

/**
 * Las funciones de src/ayudas/ se cargan en un proceso aparte: son globales, y la prueba de ErrorPage necesita que en
 * el proceso de PHPUnit no existan (ver su testAPageThatCannotBeDrawnIsTheBareBodyAndNotAnError).
 */
final class AyudasDeVistaTest extends TestCase
{
    private const FUNCIONES = [
        'view', 'vista_con_error500', 'enlace', 'filtrado', 'accion', 'enlaceLugar', 'accionLugar', 'busqueda', 'cuenta',
        'esc', 't', 'et', 'fecha', 'vida', 'dinero', 'es_propietario', 'get_locale', 'get_csrf_token', 'campo_csrf',
        'campo_trampa', 'log_info', 'log_error',
    ];

    public function testTheLoaderDefinesEveryHelperThatTheViewsUse(): void
    {
        $raiz = dirname(__DIR__, 3);
        $codigo = "require '{$raiz}/vendor/autoload.php'; require '{$raiz}/src/ayudas-de-vista.php';"
            . ' echo json_encode(array_values(array_filter(' . var_export(self::FUNCIONES, true) . ', fn($f) => !function_exists($f))));';
        $faltan = $this->correr($codigo);

        $this->assertSame('[]', $faltan, 'helpers that src/ayudas-de-vista.php no longer defines');
    }

    public function testEtIsTWrittenForHtml(): void
    {
        $raiz = dirname(__DIR__, 3);
        $codigo = "require '{$raiz}/vendor/autoload.php'; require '{$raiz}/src/ayudas-de-vista.php';"
            . " echo json_encode([et('error.500'), esc(t('error.500')), et('no.existe.<b>')]);";
        [$conEt, $conEscT, $sinClave] = json_decode($this->correr($codigo), true);

        $this->assertSame($conEscT, $conEt);
        $this->assertStringNotContainsString('<b>', $sinClave, 'a key that is not in the table is shown escaped, never as markup');
    }

    private function correr(string $codigo): string
    {
        $proceso = proc_open([PHP_BINARY, '-r', $codigo], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['PATH' => (string)getenv('PATH')]);
        $this->assertIsResource($proceso);
        $salida = (string)stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $this->assertSame(0, proc_close($proceso));

        return $salida;
    }
}
