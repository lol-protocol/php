<?php

declare(strict_types=1);

/** Validador del registro de revisiones y las tablas de docs/CRITERIOS.md. */

$pruebas['comprobar-revisiones rechaza revisar el texto o las etiquetas de una cita que aún no los tiene'] = function (): void {
    $dir = proyecto();
    escribirJson($dir . '/datos/dinamicos/citas.json', ['citas' => [cita('spa-s1')]]);
    rechaza(correrComprobarRevisiones("spa,cita,spa-s1,correcto,Ana,2026-10-26,\n", proyecto: $dir), 'aún no tiene texto que revisar con el alcance cita');
    rechaza(correrComprobarRevisiones("spa,traduccion,spa-s1,correcto,Ana,2026-10-26,\n", proyecto: $dir), 'aún no tiene texto que revisar con el alcance traduccion');
    rechaza(correrComprobarRevisiones("spa,etiquetas,spa-s1,correcto,Ana,2026-10-26,\n", proyecto: $dir), 'aún no tiene etiquetas que revisar con el alcance etiquetas');
};
$pruebas['comprobar-revisiones: una cita con texto admite revisar el texto, y sin etiquetas aún no admite revisar las etiquetas'] = function (): void {
    $dir = proyecto();
    $c = leerJson($dir . '/datos/dinamicos/citas.json');
    $c['citas'][] = verificada('spa-v2', ['texto' => 'Una frase de prueba con seis palabras']);
    escribirJson($dir . '/datos/dinamicos/citas.json', $c);
    pasa(correrComprobarRevisiones("spa,cita,spa-v2,correcto,Ana,2026-10-26,\n", proyecto: $dir), '1 fila(s)');
    rechaza(correrComprobarRevisiones("spa,etiquetas,spa-v2,correcto,Ana,2026-10-26,\n", proyecto: $dir), 'aún no tiene etiquetas que revisar');
};

// Revisiones.
$pruebas['comprobar-revisiones acepta filas correctas, con comillas y comas en la nota'] = function (): void {
    pasa(correrComprobarRevisiones(
        "spa,etiquetas,spa-1,correcto,Ana,2026-10-26,\n"
        . "spa,etiquetas,spa-2,corregir,Ana,2026-10-26,\"«no» aquí es ADV, no PART\"\n"
        . "eng,etiquetas,eng-1,dudoso,Bob,2026-10-26,\"¿\"\"small\"\" ADJ o NOUN?\"\n"
        . "spa,cita,spa-v1,dudoso,Ana,2026-10-26,puntuación\n"
        . "spa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\n",
        proyecto: proyectoConCita()[0]
    ), '5 fila(s)');
};
$pruebas['comprobar-revisiones acepta una fecha de año bisiesto'] = function (): void {
    pasa(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2024-02-29,\n"), '1 fila(s)');
};

$filasMalas = [
    'un idioma de 2 letras' => ["es,etiquetas,spa-1,correcto,Ana,2026-10-26,\n", 'idioma desconocido'],
    'un alcance desconocido' => ["spa,foo,spa-1,correcto,Ana,2026-10-26,\n", 'alcance desconocido'],
    'un elemento que no existe' => ["spa,etiquetas,spa-99,correcto,Ana,2026-10-26,\n", 'no existe para el alcance'],
    'una frase de prueba con alcance cita' => ["spa,cita,spa-1,correcto,Ana,2026-10-26,\n", 'no existe para el alcance'],
    'un elemento de otro idioma' => ["spa,etiquetas,eng-1,correcto,Ana,2026-10-26,\n", 'no es del idioma'],
    'un veredicto desconocido' => ["spa,etiquetas,spa-1,ok,Ana,2026-10-26,\n", 'veredicto desconocido'],
    'un revisor vacío' => ["spa,etiquetas,spa-1,correcto,,2026-10-26,\n", 'falta el revisor'],
    'una fecha imposible' => ["spa,etiquetas,spa-1,correcto,Ana,2026-13-01,\n", 'no es AAAA-MM-DD'],
    'el 29 de febrero de un año que no es bisiesto' => ["spa,etiquetas,spa-1,correcto,Ana,2026-02-29,\n", 'no es AAAA-MM-DD'],
    'corregir sin nota' => ["spa,etiquetas,spa-1,corregir,Ana,2026-10-26,\n", 'la nota es obligatoria'],
    'dudoso sin nota' => ["spa,etiquetas,spa-1,dudoso,Ana,2026-10-26,\n", 'la nota es obligatoria'],
    'dos filas del mismo revisor para lo mismo' => ["spa,etiquetas,spa-1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-1,correcto,Ana,2026-10-27,\n", 'ya hay una fila de'],
    'una fila con menos columnas' => ["spa,etiquetas,spa-1,correcto\n", 'tiene 4 columnas'],
];
foreach ($filasMalas as $nombre => [$filas, $mensaje]) {
    $pruebas["comprobar-revisiones rechaza $nombre"] = function () use ($filas, $mensaje): void {
        rechaza(correrComprobarRevisiones($filas), $mensaje);
    };
}
$pruebas['comprobar-revisiones acepta que dos revisores revisen lo mismo'] = function (): void {
    pasa(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-1,correcto,Bob,2026-10-26,\n"), '2 fila(s)');
};
$pruebas['comprobar-revisiones rechaza una cabecera incorrecta'] = function (): void {
    rechaza(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2026-10-26,\n", 'idioma,alcance,elemento'), 'Cabecera incorrecta');
};

// Los documentos repiten datos y reglas del código: que no se desalineen sin que nada falle.
$pruebas['comprobar-revisiones con un archivo que no existe falla con un error, sin avisos de PHP'] = function (): void {
    rechaza(correr(RAIZ . '/bin/comprobar-revisiones.php', [temporal() . '/no-existe.csv']), 'No se pudo abrir');
};
$pruebas['comprobar-revisiones acepta un registro guardado con BOM (Excel y el Bloc de notas de Windows lo ponen)'] = function (): void {
    pasa(correrComprobarRevisiones("spa,cita,spa-c1,correcto,Ana,2026-10-26,\n", "\xEF\xBB\xBFidioma,alcance,elemento,veredicto,revisor,fecha,nota", '2026-12-01'), '1 fila(s)');
};
$pruebas['revisar-auto: sin la cabecera del registro (archivo vacío) se niega a escribir, y no toca el archivo'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos()], EXTRACTOS_BUENOS);
    file_put_contents($dir . '/datos/dinamicos/revisiones.csv', '');
    rechaza(correr($dir . '/bin/revisar-auto.php', ['--escribir']), 'Cabecera incorrecta');
    igual('', (string) file_get_contents($dir . '/datos/dinamicos/revisiones.csv'), 'el archivo debía quedar como estaba:');
};
$pruebas['escribirRevisiones: escribe entero y sin dejar el temporal; si no puede, deja el registro como estaba'] = function (): void {
    $ruta = temporal() . '/revisiones.csv';
    $filas = [filaDeRevision('spa', 'cita', 'spa-c1', 'correcto', 'Ana', '2026-10-26', 'con, coma y "comillas"')];
    escribirRevisiones($ruta, COLUMNAS_DE_REVISION, $filas);
    $leido = leerRevisiones($ruta);
    igual(COLUMNAS_DE_REVISION, $leido['cabecera'], 'cabecera:');
    igual($filas, array_map(static fn (array $f): array => $f[1], $leido['filas']), 'filas:');
    verdadero(!file_exists($ruta . '.tmp'), 'no debía quedar el archivo temporal');
    $antes = (string) file_get_contents($ruta);
    mkdir($ruta . '.tmp'); // el temporal no se puede abrir: la escritura falla antes de tocar el registro
    try {
        escribirRevisiones($ruta, COLUMNAS_DE_REVISION, []);
        verdadero(false, 'debía lanzar una excepción');
    } catch (RuntimeException $error) {
        verdadero(str_contains($error->getMessage(), 'no se pudo escribir'), 'mensaje: ' . $error->getMessage());
    }
    igual($antes, (string) file_get_contents($ruta), 'el registro anterior debía quedar como estaba:');
};

$pruebas['CRITERIOS.md: la tabla de idiomas coincide con datos/estaticos/idiomas.json'] = function (): void {
    $doc = textoDeCriterios();
    preg_match_all('/`([a-z]{3})` · `([a-z]{2})` \| ([^|]+?) \|/u', $doc . ' |', $m, PREG_SET_ORDER);
    $enDoc = [];
    foreach ($m as [, $c3, $c2, $nombre]) {
        $enDoc[$c3] = [$c2, trim($nombre)];
    }
    // La última columna de cada fila cierra con « |» y no con « | »: se lee aparte.
    preg_match_all('/`([a-z]{3})` · `([a-z]{2})` \| ([^|\n]+?)\s*\|?\s*$/mu', $doc, $m2, PREG_SET_ORDER);
    foreach ($m2 as [, $c3, $c2, $nombre]) {
        $enDoc[$c3] = [$c2, trim($nombre)];
    }
    $enDatos = [];
    foreach (leerJson(RAIZ . '/datos/estaticos/idiomas.json')['idiomas'] as $i) {
        $enDatos[$i['codigo']] = [$i['codigo2'], $i['nombre']];
    }
    ksort($enDoc);
    ksort($enDatos);
    igual($enDatos, $enDoc, 'la tabla de idiomas de CRITERIOS.md no coincide con datos/estaticos/idiomas.json');
};
$pruebas['CRITERIOS.md: las 17 categorías UPOS figuran en la tabla'] = function (): void {
    $doc = textoDeCriterios();
    $paleta = leerJson(RAIZ . '/datos/estaticos/paleta.json');
    foreach (array_column($paleta['categorias'], 'codigo') as $codigo) {
        verdadero(str_contains($doc, "`$codigo`"), "CRITERIOS.md no menciona la categoría $codigo");
    }
};
$pruebas['CRITERIOS.md: el largo de 6 a 20 palabras es el del validador'] = function (): void {
    $codigo = (string) file_get_contents(RAIZ . '/src/citas/reglas.php');
    preg_match('/const MINIMO_DE_PALABRAS = (\d+);/', $codigo, $min);
    preg_match('/const MAXIMO_DE_PALABRAS = (\d+);/', $codigo, $max);
    verdadero(isset($min[1], $max[1]), 'no se encuentran MINIMO_DE_PALABRAS y MAXIMO_DE_PALABRAS');
    $doc = textoDeCriterios();
    verdadero(str_contains($doc, "De {$min[1]} a {$max[1]} palabras"), 'el resumen de CRITERIOS.md no dice «De N a M palabras» con los valores del validador');
    verdadero(str_contains($doc, "entre {$min[1]} y {$max[1]} palabras"), 'las reglas de CRITERIOS.md no dicen «entre N y M palabras» con los valores del validador');
};
$pruebas['CRITERIOS.md: el año de corte de los derechos es el que calcula el validador'] = function (): void {
    $doc = textoDeCriterios();
    $limite = ultimoAnioDeFallecimiento(); // con «hoy» fijado en las pruebas
    $anio = substr(HOY_EN_PRUEBAS, 0, 4);
    verdadero(str_contains($doc, "hasta $limite (en $anio"), "CRITERIOS.md no dice «hasta $limite (en {$anio}…»");
    verdadero(str_contains($doc, 'año de hoy menos 101'), 'CRITERIOS.md no explica que el límite es el año de hoy menos 101');
};

// elementosAprobados(): lo que cuenta como revisado para el generador.
$pruebas['aprobadas: correcto y corregido aprueban'] = function (): void {
    $archivo = temporal() . '/r.csv';
    file_put_contents($archivo, "idioma,alcance,elemento,veredicto,revisor,fecha,nota\nspa,cita,spa-1,correcto,Ana,2026-10-26,\nspa,cita,spa-2,corregido,Ana,2026-10-26,\n");
    igual(['spa|cita|spa-1' => true, 'spa|cita|spa-2' => true], elementosAprobados($archivo));
};
$pruebas['aprobadas: un «corregir» o «dudoso» de otro revisor bloquea aunque haya un «correcto»'] = function (): void {
    $archivo = temporal() . '/r.csv';
    file_put_contents($archivo, "idioma,alcance,elemento,veredicto,revisor,fecha,nota\n"
        . "spa,cita,spa-1,correcto,Ana,2026-10-26,\nspa,cita,spa-1,corregir,Bob,2026-10-26,cambia una coma\n"
        . "spa,cita,spa-2,dudoso,Bob,2026-10-26,no sé\nspa,cita,spa-2,correcto,Ana,2026-10-26,\n"
        . "spa,cita,spa-3,correcto,Ana,2026-10-26,\n");
    igual(['spa|cita|spa-3' => true], elementosAprobados($archivo));
};

$pruebas['las filas de revisión: columnas completas y clave del elemento'] = function (): void {
    verdadero(esFilaDeRevisionCompleta(['spa', 'cita', 'spa-c1', 'correcto', 'x', '2026-01-01', '']), 'siete columnas');
    verdadero(!esFilaDeRevisionCompleta(['spa', 'cita', 'spa-c1']), 'tres columnas');
    igual('spa|etiquetas|spa-c1', claveDeElemento('spa', 'etiquetas', 'spa-c1'));
    igual('spa|cita|spa-c1', claveDeFila(['spa', 'cita', 'spa-c1', 'correcto', 'x', '2026-01-01', '']));
};
