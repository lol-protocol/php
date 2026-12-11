<?php

declare(strict_types=1);

/** Arma todos los archivos de generado/piezas/ en memoria. */

/**
 * @param list<string> $pendientes ids de citas que esperan revisión (se llena)
 * @return array<string, string> ruta relativa a CARPETA_PIEZAS => contenido
 */
function generarPiezas(array &$pendientes): array
{
    $paleta = leerJson(DATOS_ESTATICOS . '/paleta.json');
    $categorias = categoriasPorCodigo($paleta);
    $frases = frasesParaGenerar(
        leerJson(DATOS_ESTATICOS . '/ejemplos.json'),
        leerJson(DATOS_DINAMICOS . '/citas.json'),
        leerJson(DATOS_ESTATICOS . '/idiomas.json'),
        elementosAprobados(ARCHIVO_REVISIONES),
        $pendientes
    );

    $cssDelJuego = (string) file_get_contents(CARPETA_WEB . '/juego.css');
    $jsDelJuego = (string) file_get_contents(CARPETA_WEB . '/juego.js');
    $archivos = [
        'citas-pos.css' => hojaDeEstilos($paleta) . "\n",
        'citas-pos-juego.css' => $cssDelJuego,
        'citas-pos-juego.js' => $jsDelJuego,
    ];
    $fragmentosDelJuego = [];
    foreach ($frases as $frase) {
        $base = "{$frase['carpeta']}/{$frase['id']}";
        $archivos["$base.correo.html"] = piezaDeCorreo($paleta, $categorias, $frase);
        $archivos["$base.sitio.html"] = piezaDeSitio($paleta, $categorias, $frase);
        $fragmentosDelJuego[] = $archivos["$base.juego.html"] = piezaDeJuego($categorias, $frase);
    }
    $archivos['demo-juego.html'] = paginaDemoDelJuego(hojaDeEstilos($paleta) . "\n" . $cssDelJuego, $jsDelJuego, $fragmentosDelJuego);
    return $archivos;
}
