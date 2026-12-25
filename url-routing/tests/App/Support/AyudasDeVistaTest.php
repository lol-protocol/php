<?php

declare(strict_types=1);

namespace Tests\App\Support;

use PHPUnit\Framework\TestCase;
use Tests\Support\EvaluaAyudasDeVista;

/**
 * Las funciones de src/ayudas/ se cargan en un proceso aparte: son globales, y la prueba de ErrorPage necesita que en
 * el proceso de PHPUnit no existan (ver su testAPageThatCannotBeDrawnIsTheBareBodyAndNotAnError).
 */
final class AyudasDeVistaTest extends TestCase
{
    use EvaluaAyudasDeVista;

    private const FUNCIONES = [
        'view', 'vista_con_error500', 'enlace', 'filtrado', 'accion', 'enlaceLugar', 'accionLugar', 'busqueda', 'cuenta',
        'esc', 't', 'et', 'fecha', 'vida', 'dinero', 'es_propietario', 'get_locale', 'get_csrf_token', 'campo_csrf',
        'campo_oculto', 'abrir_formulario', 'campo_cantidad', 'parrafo', 'muestra_de_color', 'campo_trampa', 'campo_opciones', 'casilla', 'error_de_campo', 'error_descrito_en', 'log_info', 'log_error',
        'ancla', 'nombre_completo', 'ancla_persona', 'ancla_suceso', 'ancla_lugar', 'lista_de_enlaces', 'tabla', 'secciones',
        'secciones_de', 'secciones_de_cuenta',
    ];

    public function testTheLoaderDefinesEveryHelperThatTheViewsUse(): void
    {
        $faltan = $this->evaluar('array_values(array_filter(' . var_export(self::FUNCIONES, true) . ', fn($f) => !function_exists($f)))');

        $this->assertSame([], $faltan, 'helpers that src/ayudas-de-vista.php no longer defines');
    }

    public function testEtIsTWrittenForHtml(): void
    {
        [$conEt, $conEscT, $sinClave] = $this->evaluar("[et('error.500'), esc(t('error.500')), et('no.existe.<b>')]");

        $this->assertSame($conEscT, $conEt);
        $this->assertStringNotContainsString('<b>', $sinClave, 'a key that is not in the table is shown escaped, never as markup');
    }
}
