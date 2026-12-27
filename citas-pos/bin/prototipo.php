<?php

declare(strict_types=1);

/**
 * Genera generado/prototipo.html (un solo archivo, sin servidor ni conexión) a partir de
 * datos/estaticos/paleta.json y datos/estaticos/ejemplos.json.
 *
 *   php citas-pos/bin/prototipo.php              # escribe generado/prototipo.html
 *   php citas-pos/bin/prototipo.php --comprobar  # falla si lo guardado no coincide con lo que se generaría
 *
 * Es un prototipo para ver la paleta, no una pieza final: las frases no son citas.
 */

require_once __DIR__ . '/../src/cargar.php';

/**
 * @param list<string> $argv
 *
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function main(array $argv): int
{
    try {
        exigirSoloBanderas($argv, ['--comprobar']);
        $html = generarPrototipo();
    } catch (RuntimeException | InvalidArgumentException $error) {
        return salirConError($error);
    }
    if (in_array('--comprobar', $argv, true)) {
        if (!is_file(ARCHIVO_PROTOTIPO) || file_get_contents(ARCHIVO_PROTOTIPO) !== $html) {
            avisarError('generado/prototipo.html no está al día: corre php citas-pos/bin/prototipo.php');
            return 1;
        }
        echo "generado/prototipo.html está al día.\n";
        return 0;
    }
    if (!is_dir(dirname(ARCHIVO_PROTOTIPO))) {
        mkdir(dirname(ARCHIVO_PROTOTIPO), 0775, true);
    }
    file_put_contents(ARCHIVO_PROTOTIPO, $html);
    echo 'Escrito ' . realpath(ARCHIVO_PROTOTIPO) . ' (' . strlen($html) . " bytes)\n";
    return 0;
}

exit(main($argv));
