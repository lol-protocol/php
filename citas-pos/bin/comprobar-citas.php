<?php

declare(strict_types=1);

/**
 * Valida datos/dinamicos/citas.json: que cada cita tenga la ficha completa de docs/CRITERIOS.md y que ninguna
 * figure como «verificada» sin texto exacto, edición y dos fuentes independientes.
 *
 *   php citas-pos/bin/comprobar-citas.php            # valida citas-pos/datos/dinamicos/citas.json
 *   php citas-pos/bin/comprobar-citas.php otro.json  # valida otro archivo (para probar)
 *
 * Las fechas y el año de corte de los derechos salen de «hoy»: CITAS_POS_HOY=AAAA-MM-DD lo fija.
 *
 * No comprueba que el texto coincida con la fuente (eso es trabajo de una persona o del revisor
 * automático, bin/revisar-auto.php, que lo hace contra los extractos guardados): comprueba que la ficha
 * diga lo que hace falta para poder comprobarlo.
 */

require_once __DIR__ . '/../src/cargar.php';

/** @param list<string> $argv */
function main(array $argv): int
{
    try {
        fechaDeHoy(); // una CITAS_POS_HOY inválida se avisa aunque no haya ninguna fecha que comprobar
        $idiomas = array_column(leerJson(DATOS_ESTATICOS . '/idiomas.json')['idiomas'], null, 'codigo');
        [$errores, $porEstado] = validarCitas(leerJson($argv[1] ?? DATOS_DINAMICOS . '/citas.json'), $idiomas);
    } catch (RuntimeException $error) {
        fwrite(STDERR, 'ERROR  ' . $error->getMessage() . "\n");
        return 1;
    }

    foreach ($errores as $error) {
        echo "ERROR  $error\n";
    }
    printf("%d cita(s): %d verificada(s), %d sin verificar, %d descartada(s).\n", array_sum($porEstado), $porEstado['verificada'], $porEstado['sin-verificar'], $porEstado['descartada']);
    echo $errores === [] ? "Citas correctas.\n" : count($errores) . " error(es).\n";
    return $errores === [] ? 0 : 1;
}

exit(main($argv));
