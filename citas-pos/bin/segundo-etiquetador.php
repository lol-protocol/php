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
 *
 * Etiqueta las citas en español que tienen texto y las frases de prueba en español del prototipo, y muestra, de las que
 * tienen etiquetas a mano, cuánto coinciden con las de la máquina. Solo español: es lo único que el etiquetador sabe hoy.
 */

require_once __DIR__ . '/../src/cargar.php';

/**
 * @param list<string> $argv
 * @return array{comprobar: bool, carpeta: string, python: string}
 * @throws InvalidArgumentException con el mensaje para mostrar si un argumento no se conoce o viene vacío
 */
function leerArgumentos(array $argv): array
{
    $opciones = ['comprobar' => false, 'carpeta' => CARPETA_ETIQUETADOR_POR_DEFECTO, 'python' => 'python3'];
    foreach (array_slice($argv, 1) as $argumento) {
        if ($argumento === '--comprobar') {
            $opciones['comprobar'] = true;
        } elseif (str_starts_with($argumento, '--etiquetador=') && strlen($argumento) > 14) {
            $opciones['carpeta'] = substr($argumento, 14);
        } elseif (str_starts_with($argumento, '--python=') && strlen($argumento) > 9) {
            $opciones['python'] = substr($argumento, 9);
        } else {
            throw new InvalidArgumentException("Argumento desconocido o inválido: $argumento");
        }
    }
    return $opciones;
}

/**
 * Muestra, de las frases con etiquetas a mano, cuánto coinciden con las de la máquina, y las contracciones que se separaron.
 *
 * @param array<string, mixed> $segundo
 * @param array<string, string> $frases
 * @param array<string, list<string>> $contracciones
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

/** @param list<string> $argv */
function main(array $argv): int
{
    try {
        $opciones = leerArgumentos($argv);
    } catch (InvalidArgumentException $error) {
        fwrite(STDERR, $error->getMessage() . "\n");
        return 1;
    }

    try {
        $citas = leerJson(DATOS_DINAMICOS . '/citas.json')['citas'] ?? [];
        $ejemplos = leerJson(DATOS_ESTATICOS . '/ejemplos.json')['ejemplos'] ?? [];
        $herramienta = herramientaDelEtiquetador($opciones['carpeta']);
        $etiquetas = [];
        $contracciones = [];
        $frases = frasesParaElSegundoEtiquetador($citas, $ejemplos);
        foreach ($frases as $id => $texto) {
            $resultado = palabrasDelEtiquetador($id, $texto, correrEtiquetador($opciones['python'], $opciones['carpeta'], $texto));
            $etiquetas[$id] = $resultado['palabras'];
            if ($resultado['contracciones'] !== []) {
                $contracciones[$id] = $resultado['contracciones'];
            }
        }
    } catch (RuntimeException | JsonException $error) {
        fwrite(STDERR, 'ERROR ' . $error->getMessage() . "\n");
        return 1;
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
        fwrite(STDERR, "ERROR No se pudo escribir datos/dinamicos/segundo-etiquetador.json.\n");
        return 1;
    }
    echo "datos/dinamicos/segundo-etiquetador.json escrito ($cuantas).\n";
    return 0;
}

exit(main($argv));
