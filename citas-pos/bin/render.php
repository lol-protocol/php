<?php

declare(strict_types=1);

/**
 * Genera las piezas de cita coloreada para el correo y para el sitio, en generado/piezas/:
 *
 *   generado/piezas/citas-pos.css                 la hoja de estilo del sitio (colores y marcas de datos/estaticos/paleta.json)
 *   generado/piezas/<origen>/<id>.correo.html     fragmento para el correo: estilos en línea, sin CSS ni imágenes
 *   generado/piezas/<origen>/<id>.sitio.html      fragmento para el sitio: clases que usa citas-pos.css
 *   generado/piezas/<origen>/<id>.juego.html      fragmento de «Adivina la categoría» (con citas-pos-juego.css y .js)
 *   generado/piezas/citas-pos-juego.css y .js     copias de web/juego.css y web/juego.js, que se escriben a mano
 *   generado/piezas/demo-juego.html               una página autónoma para probar el juego, con todas las frases
 *
 * <origen> es «ejemplos» (las frases de prueba de datos/estaticos/ejemplos.json, que NO son citas) o «citas»
 * (las de datos/dinamicos/citas.json). Una cita solo se genera si está «verificada», tiene etiquetas y su
 * texto y sus etiquetas tienen una revisión «correcta» o «corregida» en datos/dinamicos/revisiones.csv: este
 * script no publica nada sin revisar.
 *
 *   php citas-pos/bin/render.php              # escribe generado/piezas/
 *   php citas-pos/bin/render.php --comprobar  # falla si generado/piezas/ no coincide con lo que se generaría
 *   php citas-pos/bin/render.php --interruptores=../interruptores --destino=/ruta/otra
 *       # solo los canales (sitio, correo, juego) que el interruptor pos.citas tiene encendidos. Exige una carpeta de
 *       # destino que no sea generado/piezas/: con el interruptor de fábrica (pos.citas apagada) no sale nada, y filtrar sobre
 *       # generado/piezas/ borraría las piezas guardadas. No se combina con --comprobar.
 *
 * Límite: el fragmento del correo no se ha probado en clientes de correo reales. Lleva su propio
 * fondo claro, así que el contraste que mide comprobar-paleta.php vale aunque el cliente use tema
 * oscuro, salvo que el cliente invierta los colores a la fuerza. Si un cliente ignora el estilo del
 * subrayado, los grupos se distinguen solo por el color.
 */

require_once __DIR__ . '/../src/cargar.php';

/**
 * Lo que pide la línea de comandos, ya comprobado.
 *
 * @param list<string> $argv
 * @return array{interruptores: string|null, destino: string, comprobando: bool}
 * @throws InvalidArgumentException con el mensaje para mostrar si las opciones no se pueden combinar
 */
function leerArgumentosDeRender(array $argv): array
{
    $carpetaDeInterruptores = null;
    $destino = CARPETA_PIEZAS;
    $comprobando = false;
    foreach (array_slice($argv, 1) as $argumento) {
        if ($argumento === '--comprobar') {
            $comprobando = true;
        } elseif (($valor = valorDeOpcion($argumento, 'interruptores')) !== null) {
            $carpetaDeInterruptores = $valor;
        } elseif (($valor = valorDeOpcion($argumento, 'destino')) !== null) {
            $destino = rtrim($valor, '/');
        } else {
            throw argumentoDesconocido($argumento);
        }
    }
    if ($carpetaDeInterruptores === '' || $destino === '') {
        throw new InvalidArgumentException("--interruptores y --destino necesitan una carpeta: --interruptores=../interruptores --destino=/ruta");
    }
    if ($comprobando && ($carpetaDeInterruptores !== null || $destino !== CARPETA_PIEZAS)) {
        throw new InvalidArgumentException('--comprobar compara generado/piezas/ con lo que se genera sin filtrar: no admite --interruptores ni --destino.');
    }
    if ($carpetaDeInterruptores !== null && ($destino === CARPETA_PIEZAS || (realpath($destino) !== false && realpath($destino) === realpath(CARPETA_PIEZAS)))) {
        throw new InvalidArgumentException('--interruptores necesita --destino=<otra carpeta>: filtrar sobre generado/piezas/ borraría las piezas guardadas.');
    }
    return ['interruptores' => $carpetaDeInterruptores, 'destino' => $destino, 'comprobando' => $comprobando];
}

/**
 * --comprobar: compara lo que se generaría con lo guardado en generado/piezas/.
 *
 * @param array<string, string> $archivos
 */
function comprobarPiezas(array $archivos): int
{
    $diferencias = diferenciasConLoGuardado($archivos);
    foreach ($diferencias as $diferencia) {
        avisarError($diferencia);
    }
    if ($diferencias !== []) {
        fwrite(STDERR, "Corre: php citas-pos/bin/render.php\n");
        return 1;
    }
    echo 'generado/piezas/ está al día (' . count($archivos) . " archivos).\n";
    return 0;
}

/** @param list<string> $argv */
function main(array $argv): int
{
    try {
        $opciones = leerArgumentosDeRender($argv);
    } catch (InvalidArgumentException $error) {
        return salirConError($error, 2);
    }
    $destino = $opciones['destino'];
    // Los canales se leen antes de generar o escribir nada: un interruptor ilegible no deja el destino a medias.
    $canales = null;
    if ($opciones['interruptores'] !== null) {
        try {
            $canales = canalesActivosDeInterruptores($opciones['interruptores']);
        } catch (Throwable $error) {
            avisarError('--interruptores: ' . $error->getMessage());
            return 2;
        }
    }

    $pendientes = [];
    try {
        $archivos = generarPiezas($pendientes);
        if ($canales !== null) {
            $archivos = filtrarPorCanales($archivos, $canales);
        }
    } catch (RuntimeException $error) {
        return salirConError($error);
    }
    if ($pendientes !== []) {
        echo 'Sin generar, falta su revisión en datos/dinamicos/revisiones.csv: ' . implode(', ', $pendientes) . ".\n";
    }

    if ($opciones['comprobando']) {
        return comprobarPiezas($archivos);
    }

    try {
        escribirPiezas($destino, $archivos);
    } catch (RuntimeException $error) {
        return salirConError($error);
    }
    echo 'Escritos ' . count($archivos) . ' archivos en ' . ($destino === CARPETA_PIEZAS ? 'citas-pos/generado/piezas/' : $destino . '/') . ($canales !== null ? ' (canales: ' . ($canales === [] ? 'ninguno' : implode(', ', $canales)) . ')' : '') . ".\n";
    return 0;
}

exit(main($argv));
