<?php

declare(strict_types=1);

/** Lo común a todas las pruebas: rutas, afirmaciones, carpetas temporales y cómo correr un script de bin/. */

const RAIZ = __DIR__ . '/../..';

require_once RAIZ . '/src/cargar.php';

/** El «hoy» con el que corren los scripts en las pruebas, para que no dependan del reloj (ver CITAS_POS_HOY). */
const HOY_EN_PRUEBAS = '2026-11-06';
putenv('CITAS_POS_HOY=' . HOY_EN_PRUEBAS);

/** @var list<string> carpetas temporales por borrar al terminar */
$GLOBALS['temporales'] = [];

register_shutdown_function(static function (): void {
    foreach ($GLOBALS['temporales'] as $dir) {
        borrar($dir);
    }
});

function igual(mixed $esperado, mixed $obtenido): void
{
    if ($esperado !== $obtenido) {
        throw new RuntimeException('esperado ' . var_export($esperado, true) . ', obtenido ' . var_export($obtenido, true));
    }
}

function verdadero(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function borrar(string $ruta): void
{
    if (is_file($ruta) || is_link($ruta)) {
        unlink($ruta);
        return;
    }
    if (!is_dir($ruta)) {
        return;
    }
    foreach (scandir($ruta) ?: [] as $e) {
        if ($e !== '.' && $e !== '..') {
            borrar($ruta . '/' . $e);
        }
    }
    rmdir($ruta);
}

function copiar(string $origen, string $destino): void
{
    if (is_file($origen)) {
        copy($origen, $destino);
        return;
    }
    mkdir($destino, 0775, true);
    foreach (scandir($origen) ?: [] as $e) {
        if ($e !== '.' && $e !== '..') {
            copiar($origen . '/' . $e, $destino . '/' . $e);
        }
    }
}

function temporal(): string
{
    $dir = sys_get_temp_dir() . '/citas-pos-pruebas-' . bin2hex(random_bytes(6));
    mkdir($dir, 0775, true);
    $GLOBALS['temporales'][] = $dir;
    return $dir;
}

/**
 * Una copia del proyecto para romperla: bin/, src/, datos/, web/ y generado/. El registro de revisiones de la copia
 * empieza vacío (solo la cabecera), para que las pruebas no dependan de las revisiones reales ni de sus fechas.
 */
function proyecto(): string
{
    $dir = temporal();
    foreach (['bin', 'src', 'datos', 'web', 'generado'] as $carpeta) {
        copiar(RAIZ . '/' . $carpeta, $dir . '/' . $carpeta);
    }
    file_put_contents($dir . '/datos/dinamicos/revisiones.csv', "idioma,alcance,elemento,veredicto,revisor,fecha,nota\n");
    return $dir;
}

/**
 * @param list<string> $argumentos
 * @return array{int, string} código de salida y lo que escribió (salida y errores juntos)
 */
function correr(string $script, array $argumentos = [], ?string $hoy = null): array
{
    $orden = 'CITAS_POS_HOY=' . escapeshellarg($hoy ?? HOY_EN_PRUEBAS) . ' ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script);
    foreach ($argumentos as $a) {
        $orden .= ' ' . escapeshellarg($a);
    }
    exec($orden . ' 2>&1', $lineas, $codigo);
    return [$codigo, implode("\n", $lineas)];
}

/** @return array{int, string} */
function correrNode(string $archivo): array
{
    exec('node --check ' . escapeshellarg($archivo) . ' 2>&1', $lineas, $codigo);
    return [$codigo, implode("\n", $lineas)];
}

/** @param array{int, string} $r */
function pasa(array $r, string $trozo = ''): void
{
    sinAvisosDePhp($r);
    verdadero($r[0] === 0, 'debía pasar y salió con código ' . $r[0] . ': ' . $r[1]);
    verdadero($trozo === '' || str_contains($r[1], $trozo), 'no dice «' . $trozo . '»: ' . $r[1]);
}

/**
 * Una salida de script sin avisos ni trazas de PHP: un script que se tropieza no cuenta como «rechazar con un mensaje».
 *
 * @param array{int, string} $r
 */
function sinAvisosDePhp(array $r): void
{
    verdadero(preg_match('/(?:PHP )?(?:Fatal error|Warning|Notice|Deprecated):|Stack trace/', $r[1]) !== 1, 'avisos de PHP: ' . $r[1]);
}

/** @param array{int, string} $r */
function rechaza(array $r, string $trozo): void
{
    sinAvisosDePhp($r);
    verdadero($r[0] === 1, 'debía fallar con código 1 y salió con ' . $r[0] . ': ' . $r[1]);
    verdadero(str_contains($r[1], $trozo), 'no dice «' . $trozo . '»: ' . $r[1]);
}

/**
 * Rompe la primera frase de datos/estaticos/ejemplos.json de una copia del proyecto con $cambio y comprueba que $script la
 * rechaza con un mensaje que contenga $trozo.
 *
 * @param callable(array<string, mixed>): array<string, mixed> $cambio recibe la primera frase y devuelve la rota
 */
function romperFrase(string $script, callable $cambio, string $trozo): void
{
    $dir = proyecto();
    $e = leerJson($dir . '/datos/estaticos/ejemplos.json');
    $e['ejemplos'][0]['frases'][0] = $cambio($e['ejemplos'][0]['frases'][0]);
    escribirJson($dir . '/datos/estaticos/ejemplos.json', $e);
    rechaza(correr($dir . '/bin/' . $script), $trozo);
}

function escribirJson(string $ruta, mixed $datos): void
{
    file_put_contents($ruta, json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n");
}
