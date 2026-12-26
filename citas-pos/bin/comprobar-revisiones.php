<?php

declare(strict_types=1);

/**
 * Valida datos/dinamicos/revisiones.csv, el registro de quién ha revisado qué (mismo formato y reglas que el de
 * Listado-colores/, con las citas en lugar de los colores).
 *
 *   php citas-pos/bin/comprobar-revisiones.php            # valida citas-pos/datos/dinamicos/revisiones.csv
 *   php citas-pos/bin/comprobar-revisiones.php otro.csv   # valida otro archivo (para probar)
 *
 * Columnas: idioma, alcance, elemento, veredicto, revisor, fecha, nota. Ver docs/REVISIONES.md.
 * La fecha no puede ser posterior a «hoy»: CITAS_POS_HOY=AAAA-MM-DD lo fija.
 */

require_once __DIR__ . '/../src/cargar.php';

/** @param list<string> $argv */
function main(array $argv): int
{
    try {
        fechaDeHoy(); // una CITAS_POS_HOY inválida se avisa aunque no haya ninguna fecha que comprobar
        $codigosDeIdioma = array_keys(leerIdiomas());
        $elementos = elementosRevisables();
        $registro = leerRevisiones($argv[1] ?? ARCHIVO_REVISIONES);
        exigirCabeceraDeRevisiones($registro);
    } catch (RuntimeException $error) {
        return salirConError($error);
    }

    $errores = erroresDeRevisiones($registro, $codigosDeIdioma, $elementos);
    foreach ($errores as $error) {
        echo "ERROR  $error\n";
    }
    $cantidadDeFilas = count($registro['filas']);
    echo $errores === [] ? "Registro correcto ($cantidadDeFilas fila(s) de revisión).\n" : count($errores) . " error(es).\n";
    return $errores === [] ? 0 : 1;
}

exit(main($argv));
