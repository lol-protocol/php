<?php

declare(strict_types=1);

/**
 * Genera datos/dinamicos/segundo-etiquetador.json, el segundo etiquetador que lee revisar-auto.php, con el etiquetador
 * POS en español de ../etiquetador-pos/ (Python 3.10 o más, sin dependencias). Ver «Segundo etiquetador» en
 * docs/REVISIONES.md.
 *
 *   php citas-pos/bin/segundo-etiquetador.php                 # etiqueta y reescribe el archivo
 *   php citas-pos/bin/segundo-etiquetador.php --comprobar     # sale con 1 si el archivo guardado no es el que sale
 *   … --etiquetador=<carpeta> --python=<ejecutable>           # dónde está el etiquetador (../etiquetador-pos) y con qué Python (python3)
 *   … --segundos=<n>                                          # cuánto se espera al etiquetador por frase (120, de 1 a 3600)
 *
 * Etiqueta las citas en español que tienen texto y las frases de prueba en español del prototipo, y muestra, de las que
 * tienen etiquetas a mano, cuánto coinciden con las de la máquina. Solo español: es lo único que el etiquetador sabe hoy.
 */

require_once __DIR__ . '/../src/cargar.php';

/**
 * @param list<string> $argv
 * @return array{comprobar: bool, carpeta: string, python: string, segundos: int}
 * @throws InvalidArgumentException con el mensaje para mostrar si un argumento no se conoce o viene vacío
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function leerArgumentosDeSegundoEtiquetador(array $argv): array
{
    $opciones = ['comprobar' => false, 'carpeta' => CARPETA_ETIQUETADOR_POR_DEFECTO, 'python' => 'python3', 'segundos' => SEGUNDOS_MAXIMOS_DEL_ETIQUETADOR];
    foreach (array_slice($argv, 1) as $argumento) {
        if ($argumento === '--comprobar') {
            $opciones['comprobar'] = true;
        } elseif (($valor = valorDeOpcion($argumento, 'etiquetador')) !== null && $valor !== '') {
            $opciones['carpeta'] = $valor;
        } elseif (($valor = valorDeOpcion($argumento, 'python')) !== null && $valor !== '') {
            $opciones['python'] = $valor;
        } elseif (($valor = valorDeOpcion($argumento, 'segundos')) !== null && preg_match('/^[1-9][0-9]{0,3}$/', $valor) === 1 && (int) $valor <= 3600) {
            $opciones['segundos'] = (int) $valor;
        } else {
            throw argumentoDesconocido($argumento);
        }
    }
    return $opciones;
}

/**
 * Muestra, de las frases con etiquetas a mano, cuánto coinciden con las de la máquina, y las contracciones que se separaron.
 *
 * @param list<array<string, mixed>> $citas
 * @param list<array<string, mixed>> $ejemplos
 * @param array<string, mixed> $segundo
 * @param array<string, string> $frases
 * @param array<string, list<string>> $contracciones
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function mostrarAcuerdos(array $citas, array $ejemplos, array $segundo, array $frases, array $contracciones): void
{
    foreach (etiquetasAManoPorId($citas, $ejemplos) as $id => $aMano) {
        if (!isset($segundo['etiquetas'][$id])) {
            continue;
        }
        $comparacion = revisarEtiquetas(['id' => $id, 'texto' => $frases[$id], 'etiquetas' => $aMano], $segundo, MIN_ACUERDO_POR_DEFECTO);
        echo "ACUERDO  $id: " . ($comparacion[1] ?? 'sin comparar') . "\n";
    }
    foreach ($contracciones as $id => $lista) {
        foreach ($lista as $contraccion) {
            echo "CONTRACCIÓN  $id: $contraccion\n";
        }
    }
}

/**
 * @param list<string> $argv
 *
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function main(array $argv): int
{
    try {
        $opciones = leerArgumentosDeSegundoEtiquetador($argv);
    } catch (InvalidArgumentException $error) {
        return salirConError($error);
    }

    try {
        $citas = leerCitas();
        $ejemplos = leerEjemplos()['ejemplos'];
        $herramienta = herramientaDelEtiquetador($opciones['carpeta']);
        $frases = frasesParaElSegundoEtiquetador($citas, $ejemplos);
        ['etiquetas' => $etiquetas, 'contracciones' => $contracciones] = etiquetarFrases($frases, $opciones['python'], $opciones['carpeta'], $opciones['segundos']);
    } catch (RuntimeException | JsonException $error) {
        return salirConError($error);
    }

    mostrarAcuerdos($citas, $ejemplos, ['herramienta' => $herramienta, 'etiquetas' => $etiquetas], $frases, $contracciones);

    $nuevo = jsonDelSegundoEtiquetador($herramienta, $etiquetas, $contracciones);
    $guardado = is_file(ARCHIVO_SEGUNDO_ETIQUETADOR) ? (string) file_get_contents(ARCHIVO_SEGUNDO_ETIQUETADOR) : null;
    $cuantas = conPlural(count($etiquetas), 'frase', 'frases');
    if ($opciones['comprobar']) {
        if ($guardado === $nuevo) {
            echo "datos/dinamicos/segundo-etiquetador.json está al día ($cuantas).\n";
            return 0;
        }
        echo "datos/dinamicos/segundo-etiquetador.json no está al día: corre php citas-pos/bin/segundo-etiquetador.php y sube el cambio.\n";
        return 1;
    }
    if ($guardado === $nuevo) {
        echo "datos/dinamicos/segundo-etiquetador.json ya estaba al día ($cuantas).\n";
        return 0;
    }
    if (file_put_contents(ARCHIVO_SEGUNDO_ETIQUETADOR, $nuevo) === false) {
        avisarError('No se pudo escribir datos/dinamicos/segundo-etiquetador.json.');
        return 1;
    }
    echo "datos/dinamicos/segundo-etiquetador.json escrito ($cuantas).\n";
    return 0;
}

exit(main($argv));
