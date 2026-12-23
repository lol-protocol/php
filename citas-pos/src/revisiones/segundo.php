<?php

declare(strict_types=1);

/**
 * El segundo etiquetador del revisor automático: etiqueta las frases en español con el etiquetador de
 * ../etiquetador-pos/ (Python) y deja el resultado en datos/dinamicos/segundo-etiquetador.json, que es lo que lee
 * revisar-auto.php. Ver «Segundo etiquetador» en docs/REVISIONES.md.
 *
 * Se genera un archivo, en vez de llamar a Python cada vez, para que render.php y revisar-auto.php sigan siendo PHP sin
 * dependencias y para que las etiquetas de la máquina queden a la vista en git, como cualquier otro dato revisable.
 */

const ARCHIVO_SEGUNDO_ETIQUETADOR = DATOS_DINAMICOS . '/segundo-etiquetador.json';
const CARPETA_ETIQUETADOR_POR_DEFECTO = RAIZ_PROYECTO . '/../etiquetador-pos';

/** El único idioma que el etiquetador sabe etiquetar hoy. */
const IDIOMA_DEL_ETIQUETADOR = 'spa';

const AVISO_SEGUNDO_ETIQUETADOR = 'Generado por citas-pos/bin/segundo-etiquetador.php con el etiquetador de etiquetador-pos/: no se edita a mano. Son las etiquetas de una máquina, no una revisión: el revisor automático las compara con las etiquetas puestas a mano. Las etiquetas a mano no se copian de aquí, o el acuerdo dejaría de medir nada.';

/**
 * Las frases que se etiquetan: las citas en español que tienen texto (en cualquier estado) y las frases de prueba en
 * español del prototipo, por id y en ese orden.
 *
 * @param list<array<string, mixed>> $citas
 * @param list<array<string, mixed>> $ejemplos los grupos de datos/estaticos/ejemplos.json
 * @return array<string, string> id => texto
 */
function frasesParaElSegundoEtiquetador(array $citas, array $ejemplos): array
{
    $frases = [];
    foreach ($citas as $cita) {
        if (($cita['idioma'] ?? null) === IDIOMA_DEL_ETIQUETADOR && esTextoNoVacio($cita['texto'] ?? null)) {
            $frases[(string) $cita['id']] = (string) $cita['texto'];
        }
    }
    foreach ($ejemplos as $grupo) {
        if (($grupo['idioma'] ?? null) !== IDIOMA_DEL_ETIQUETADOR) {
            continue;
        }
        foreach ($grupo['frases'] ?? [] as $frase) {
            $id = (string) $frase['id'];
            if (isset($frases[$id])) {
                throw new RuntimeException("El id $id está repetido entre las citas y las frases de prueba.");
            }
            $frases[$id] = (string) $frase['texto'];
        }
    }
    return $frases;
}

/**
 * Las etiquetas a mano de esas mismas frases, para medir el acuerdo (las citas sin etiquetas no salen).
 *
 * @param list<array<string, mixed>> $citas
 * @param list<array<string, mixed>> $ejemplos
 * @return array<string, list<array{string, string}>>
 */
function etiquetasAManoPorId(array $citas, array $ejemplos): array
{
    $aMano = [];
    foreach ($citas as $cita) {
        if (is_array($cita['etiquetas'] ?? null)) {
            $aMano[(string) $cita['id']] = $cita['etiquetas'];
        }
    }
    foreach ($ejemplos as $grupo) {
        foreach ($grupo['frases'] ?? [] as $frase) {
            $aMano[(string) $frase['id']] = $frase['palabras'];
        }
    }
    return $aMano;
}

/**
 * Pasa la salida JSON del etiquetador (oraciones → tokens → palabras) a la forma de citas-pos: una categoría por cada
 * trozo del texto. Un token que el etiquetador parte en varias palabras («del» = de + el, «hacerlo» = hacer + lo) se
 * queda entero, como lo escribe citas-pos, con la categoría de su primera palabra, y se anota en las contracciones.
 *
 * @param list<list<array<string, mixed>>> $oraciones
 * @return array{palabras: list<array{string, string}>, contracciones: list<string>}
 */
function palabrasDelEtiquetador(string $id, string $texto, array $oraciones): array
{
    $palabras = [];
    $contracciones = [];
    foreach ($oraciones as $oracion) {
        foreach ($oracion as $token) {
            $forma = $token['texto'] ?? null;
            $partes = $token['palabras'] ?? null;
            if (!is_string($forma) || $forma === '' || !is_array($partes) || $partes === []) {
                throw new RuntimeException("$id: el etiquetador devolvió un token sin texto o sin palabras.");
            }
            foreach ($partes as $parte) {
                if (!is_string($parte['upos'] ?? null) || !in_array($parte['upos'], UPOS, true)) {
                    throw new RuntimeException("$id: el etiquetador devolvió una categoría que no es UPOS para «{$forma}».");
                }
            }
            $palabras[] = [$forma, $partes[0]['upos']];
            if (count($partes) > 1) {
                $detalle = implode(' + ', array_map(static fn (array $p): string => "{$p['forma']} {$p['upos']}", $partes));
                $contracciones[] = "«{$forma}» ($detalle): se compara como {$partes[0]['upos']}";
            }
        }
    }
    repartirFraseEnPalabras($id, $texto, $palabras); // lanza si las palabras no reconstruyen el texto
    return ['palabras' => $palabras, 'contracciones' => $contracciones];
}

/**
 * Corre «python3 etiquetar.py --formato json» en la carpeta del etiquetador, con el texto por la entrada estándar, y
 * devuelve lo que escribió en la salida estándar.
 */
function salidaDelEtiquetador(string $python, string $carpeta, string $texto): string
{
    $variables = getenv();
    $variables['PYTHONUTF8'] = '1';
    $variables['PYTHONIOENCODING'] = 'utf-8';
    $variables['PYTHONDONTWRITEBYTECODE'] = '1';
    $proceso = @proc_open(
        [$python, 'etiquetar.py', '--formato', 'json'],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $tubos,
        $carpeta,
        $variables,
    );
    if (!is_resource($proceso)) {
        throw new RuntimeException("No se pudo correr $python en $carpeta.");
    }
    fwrite($tubos[0], $texto);
    fclose($tubos[0]);
    $salida = (string) stream_get_contents($tubos[1]);
    $errores = (string) stream_get_contents($tubos[2]);
    fclose($tubos[1]);
    fclose($tubos[2]);
    $codigo = proc_close($proceso);
    if ($codigo !== 0) {
        throw new RuntimeException("El etiquetador salió con código $codigo: " . trim($errores));
    }
    return $salida;
}

/**
 * Las oraciones que devuelve el etiquetador para un texto.
 *
 * @return list<list<array<string, mixed>>>
 */
function correrEtiquetador(string $python, string $carpeta, string $texto): array
{
    try {
        $oraciones = json_decode(salidaDelEtiquetador($python, $carpeta, $texto), true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new RuntimeException('El etiquetador no devolvió JSON: ' . $error->getMessage());
    }
    if (!is_array($oraciones) || !array_is_list($oraciones)) {
        throw new RuntimeException('El etiquetador no devolvió una lista de oraciones.');
    }
    return $oraciones;
}

/** Nombre del etiquetador con la huella de su modelo, para que la nota del revisor diga con qué versión comparó. */
function herramientaDelEtiquetador(string $carpeta): string
{
    $modelo = $carpeta . '/modelo/spa.json.gz';
    if (!is_file($modelo) || !is_file($carpeta . '/etiquetar.py')) {
        throw new RuntimeException("No encuentro el etiquetador en $carpeta (faltan etiquetar.py o modelo/spa.json.gz).");
    }
    return 'etiquetador-pos (modelo spa.json.gz, sha256 ' . substr((string) hash_file('sha256', $modelo), 0, 12) . ')';
}

/**
 * El contenido de segundo-etiquetador.json: una frase por línea, para que los cambios se lean bien en git.
 *
 * @param array<string, list<array{string, string}>> $etiquetas
 * @param array<string, list<string>> $contracciones
 */
function jsonDelSegundoEtiquetador(string $herramienta, array $etiquetas, array $contracciones): string
{
    $cadena = static fn (string $texto): string => json_encode($texto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $bloque = static function (array $porId, callable $valor) use ($cadena): string {
        if ($porId === []) {
            return '{}';
        }
        $lineas = [];
        foreach ($porId as $id => $lista) {
            $lineas[] = '    ' . $cadena((string) $id) . ': [' . implode(', ', array_map($valor, $lista)) . ']';
        }
        return "{\n" . implode(",\n", $lineas) . "\n  }";
    };
    return "{\n"
        . '  "aviso": ' . $cadena(AVISO_SEGUNDO_ETIQUETADOR) . ",\n"
        . '  "herramienta": ' . $cadena($herramienta) . ",\n"
        . '  "etiquetas": ' . $bloque($etiquetas, static fn (array $par): string => '[' . $cadena($par[0]) . ', ' . $cadena($par[1]) . ']') . ",\n"
        . '  "contracciones": ' . $bloque($contracciones, $cadena) . "\n"
        . "}\n";
}
