<?php

declare(strict_types=1);

/** revisar-auto.php. */

// --- revisor automático y descarga de fuentes ------------------------------------------------------------------------

/**
 * Una copia del proyecto con estas citas y estos extractos (ruta bajo datos/ => contenido).
 *
 * @param list<array<string, mixed>> $citas
 * @param array<string, string> $extractos
 */
function proyectoConCitas(array $citas, array $extractos = []): string
{
    $dir = proyecto();
    escribirJson($dir . '/datos/dinamicos/citas.json', ['citas' => $citas]);
    foreach ($extractos as $ruta => $contenido) {
        @mkdir(dirname($dir . '/datos/dinamicos/' . $ruta), 0775, true);
        file_put_contents($dir . '/datos/dinamicos/' . $ruta, $contenido);
    }
    return $dir;
}

/** @return array<string, string|bool> */
function fuenteConExtracto(string $sitio, string $extracto): array
{
    return fuente($sitio) + ['extracto' => $extracto];
}

const TEXTO_DE_PRUEBA = 'Una frase de prueba con seis palabras';

/** @return array<string, mixed> una cita verificada con dos extractos de sitios distintos */
function citaConExtractos(array $cambios = []): array
{
    return verificada('spa-t1', array_merge([
        'fuentes' => [fuenteConExtracto('a.org', 'extractos/a.txt'), fuenteConExtracto('b.org', 'extractos/b.txt')],
    ], $cambios));
}

const EXTRACTOS_BUENOS = ['extractos/a.txt' => "Prólogo.\nUna frase de prueba\ncon seis   palabras\nFin.", 'extractos/b.txt' => 'Otro libro: Una frase de prueba con seis palabras. Fin.'];

$pruebas['revisar-auto: con el registro al día no hace nada, y --comprobar sale con 0'] = function (): void {
    pasa(correr(RAIZ . '/bin/revisar-auto.php'), 'no tiene nada que poner');
    pasa(correr(RAIZ . '/bin/revisar-auto.php', ['--comprobar']), 'no tiene nada que poner');
};

$pruebas['revisar-auto: dos extractos de sitios distintos con el texto exacto dan «correcto», y el registro sigue válido'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos()], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php'), 'PONER');
    igual(1, count(leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas']) + 1); // en seco no escribió nada
    rechaza(correr($dir . '/bin/revisar-auto.php', ['--comprobar']), 'por poner o cambiar');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), '1 fila(s) escrita(s)');
    $filas = leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas'];
    igual(['spa', 'cita', 'spa-t1', 'correcto', 'auto:revisar-auto', HOY_EN_PRUEBAS], array_slice($filas[0][1], 0, 6));
    pasa(correr($dir . '/bin/comprobar-revisiones.php'), 'Registro correcto');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--comprobar']), 'no tiene nada que poner');
    verdadero(isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|cita|spa-t1']), 'el «correcto» automático tenía que aprobar la cita');
};

foreach ([
    'un extracto sin el texto exacto' => [['extractos/a.txt' => 'Una frase de prueba con seis palabras', 'extractos/b.txt' => 'Una frase de prueba, con seis palabras'], 'no contiene el texto exacto'],
    'un extracto que falta' => [['extractos/a.txt' => 'Una frase de prueba con seis palabras'], 'no tiene un extracto guardado'],
] as $nombre => [$extractos, $motivo]) {
    $pruebas["revisar-auto: $nombre da «dudoso»"] = function () use ($extractos, $motivo): void {
        $dir = proyectoConCitas([citaConExtractos()], $extractos);
        pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), $motivo);
        igual('dudoso', leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas'][0][1][3]);
        verdadero(!isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|cita|spa-t1']), 'un «dudoso» no aprueba');
    };
}

$pruebas['revisar-auto: dos extractos del mismo sitio cuentan como uno'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['fuentes' => [fuenteConExtracto('a.org', 'extractos/a.txt'), fuenteConExtracto('www.a.org', 'extractos/b.txt')]])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php'), 'hay 1');
};

$pruebas['revisar-auto: dos fuentes con el mismo extracto (el mismo archivo o una copia) cuentan como un solo texto'] = function (): void {
    $mismoArchivo = [fuenteConExtracto('a.org', 'extractos/a.txt'), fuenteConExtracto('b.org', 'extractos/a.txt')];
    $dir = proyectoConCitas([citaConExtractos(['fuentes' => $mismoArchivo])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php'), 'el extracto de la fuente 2 es idéntico al de la fuente 1');
    $copia = ['extractos/a.txt' => EXTRACTOS_BUENOS['extractos/a.txt'], 'extractos/b.txt' => EXTRACTOS_BUENOS['extractos/a.txt']];
    $dir = proyectoConCitas([citaConExtractos()], $copia);
    $salida = correr($dir . '/bin/revisar-auto.php', ['--escribir']);
    pasa($salida, 'idéntico al de la fuente 1');
    igual('dudoso', leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas'][0][1][3]);
};

$pruebas['revisar-auto: una ruta de extracto con un byte NUL no se lee, y no tumba el script'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['fuentes' => [fuenteConExtracto('a.org', "extractos/a\0.txt"), fuenteConExtracto('b.org', 'extractos/b.txt')]])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php'), 'la fuente 1 no tiene un extracto guardado');
};

$pruebas['revisar-auto: un extracto fuera de datos/dinamicos/ no se lee'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['fuentes' => [fuenteConExtracto('a.org', '../fuera.txt'), fuenteConExtracto('b.org', 'extractos/b.txt')]])], EXTRACTOS_BUENOS);
    file_put_contents($dir . '/datos/fuera.txt', TEXTO_DE_PRUEBA); // fuera de datos/dinamicos/: no se puede leer aunque exista
    pasa(correr($dir . '/bin/revisar-auto.php'), 'la fuente 1 no tiene un extracto guardado');
};

$pruebas['revisar-auto: no toca un elemento que una persona dejó en «corregir» ni su fila'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos()], EXTRACTOS_BUENOS);
    $antes = "idioma,alcance,elemento,veredicto,revisor,fecha,nota\nspa,cita,spa-t1,corregir,Ana,2026-11-01,Falta una coma\n";
    file_put_contents($dir . '/datos/dinamicos/revisiones.csv', $antes);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), 'BLOQUEADA');
    igual($antes, file_get_contents($dir . '/datos/dinamicos/revisiones.csv'));
};

$pruebas['revisar-auto: cambia su fila en lugar de repetirla y deja intactas las de otros'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos()], EXTRACTOS_BUENOS);
    file_put_contents($dir . '/datos/dinamicos/revisiones.csv', "idioma,alcance,elemento,veredicto,revisor,fecha,nota\nspa,cita,spa-t1,correcto,Ana,2026-11-01,\nspa,cita,spa-t1,dudoso,auto:revisar-auto,2026-11-02,vieja\n");
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), 'CAMBIAR');
    $filas = leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas'];
    igual(2, count($filas));
    igual('Ana', $filas[0][1][4]);
    igual(['correcto', 'auto:revisar-auto', HOY_EN_PRUEBAS], [$filas[1][1][3], $filas[1][1][4], $filas[1][1][5]]);
    pasa(correr($dir . '/bin/comprobar-revisiones.php'), 'Registro correcto');
};

/** @param array<string, list<array{string, string}>> $etiquetas */
function segundoEtiquetador(array $etiquetas): string
{
    $ruta = temporal() . '/segundo.json';
    escribirJson($ruta, ['herramienta' => 'Stanza de prueba', 'etiquetas' => $etiquetas]);
    return $ruta;
}

$pruebas['revisar-auto: etiquetas iguales a las del segundo etiquetador dan «correcto» y dejan la herramienta en la nota'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => ETIQUETAS_DE_PRUEBA])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir', '--segundo=' . segundoEtiquetador(['spa-t1' => ETIQUETAS_DE_PRUEBA])]), '2 fila(s)');
    $filas = array_column(array_map(static fn (array $p): array => $p[1], leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas']), null, 1);
    igual('correcto', $filas['etiquetas'][3]);
    verdadero(str_contains($filas['etiquetas'][6], '100.0 % de acuerdo con Stanza de prueba'), $filas['etiquetas'][6]);
    pasa(correr($dir . '/bin/comprobar-revisiones.php'), 'Registro correcto');
};

$pruebas['revisar-auto: etiquetas que discrepan por debajo del mínimo dan «dudoso» y nombran las palabras'] = function (): void {
    $otras = ETIQUETAS_DE_PRUEBA;
    $otras[1][1] = 'VERB';
    $otras[3][1] = 'ADJ';
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => ETIQUETAS_DE_PRUEBA])], EXTRACTOS_BUENOS);
    $salida = correr($dir . '/bin/revisar-auto.php', ['--segundo=' . segundoEtiquetador(['spa-t1' => $otras])]);
    pasa($salida, 'dudoso. 71.4 % de acuerdo');
    verdadero(str_contains($salida[1], 'frase (NOUN / VERB)'), $salida[1]);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--min-acuerdo=70', '--segundo=' . segundoEtiquetador(['spa-t1' => $otras])]), 'etiquetas): correcto');
};

$pruebas['revisar-auto: sin segundo etiquetador no pone fila de etiquetas y lo avisa'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => ETIQUETAS_DE_PRUEBA])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), 'SIN COMPARAR');
    igual(1, count(leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas']));
};

$pruebas['revisar-auto: etiquetas que no reconstruyen el texto dan «dudoso» aunque no haya segundo etiquetador'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => [['Otra', 'DET'], ['cosa', 'NOUN']]])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php'), 'no reconstruyen el texto');
};

$pruebas['revisar-auto: rechaza argumentos desconocidos y un acuerdo mínimo fuera de 0 a 100'] = function (): void {
    rechaza(correr(RAIZ . '/bin/revisar-auto.php', ['--nada']), 'ERROR  Argumento desconocido');
    rechaza(correr(RAIZ . '/bin/revisar-auto.php', ['--min-acuerdo=101']), 'inválido');
};

$pruebas['revisar-auto: un «correcto» que ya no se puede comprobar pasa a «dudoso» y deja de aprobar (sin segundo etiquetador)'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => ETIQUETAS_DE_PRUEBA])], EXTRACTOS_BUENOS);
    $segundo = segundoEtiquetador(['spa-t1' => ETIQUETAS_DE_PRUEBA]);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir', '--segundo=' . $segundo]), '2 fila(s)');
    verdadero(isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|etiquetas|spa-t1']), 'antes tenía que aprobar');
    rechaza(correr($dir . '/bin/revisar-auto.php', ['--comprobar', '--segundo=/no/existe.json']), 'OBSOLETA');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir', '--segundo=/no/existe.json']), '1 fila(s)');
    verdadero(!isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|etiquetas|spa-t1']), 'ya no tenía que aprobar');
    verdadero(isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|cita|spa-t1']), 'la cita sigue comprobable');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--comprobar', '--segundo=/no/existe.json']), 'no tiene nada que poner');
    pasa(correr($dir . '/bin/comprobar-revisiones.php'), 'Registro correcto');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir', '--segundo=' . $segundo]), 'CAMBIAR'); // vuelve el segundo etiquetador: se recupera
    verdadero(isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|etiquetas|spa-t1']), 'recuperada');
};

$pruebas['revisar-auto: fuentes en forma de objeto, etiquetas torcidas o un id que no es texto no rompen el script'] = function (): void {
    $casos = [
        ['fuentes' => ['a' => ['url' => 'https://a.org/x', 'extracto' => 'fuentes/a.txt']]],
        ['etiquetas' => [['uno']]],
        ['etiquetas' => ['a' => [['x', 'NOUN']]]],
        ['etiquetas' => [[1, 'NOUN']]],
        ['id' => ['x']],
        ['idioma' => null],
    ];
    foreach ($casos as $cambios) {
        $dir = proyectoConCitas([citaConExtractos($cambios)], EXTRACTOS_BUENOS);
        $r = correr($dir . '/bin/revisar-auto.php');
        verdadero(!preg_match('/Warning|Notice|Deprecated|Fatal|Stack trace/', $r[1]), json_encode($cambios) . ': avisos de PHP: ' . $r[1]);
        verdadero($r[0] === 0 || $r[0] === 1, json_encode($cambios) . ': salió con ' . $r[0]);
    }
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => [['uno']]])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php'), 'Las etiquetas no tienen la forma [palabra, categoría]');
};

$pruebas['citas.json que no es una lista de fichas con id, idioma y estado: los scripts que lo leen avisan, sin traza'] = function (): void {
    $malas = [
        ['a' => ['id' => 'spa-x', 'idioma' => 'spa', 'estado' => 'verificada']], // un objeto en vez de una lista
        [['idioma' => 'spa', 'estado' => 'verificada']], // sin id
        [['id' => ['spa-x'], 'idioma' => 'spa', 'estado' => 'verificada']], // id que no es texto
    ];
    foreach ($malas as $citas) {
        $dir = proyectoConCitas($citas);
        foreach ([['revisar-auto.php', []], ['comprobar-revisiones.php', []], ['render.php', ['--comprobar']], ['segundo-etiquetador.php', ['--comprobar']]] as [$script, $argumentos]) {
            $r = correr($dir . '/bin/' . $script, $argumentos);
            rechaza($r, 'datos/dinamicos/citas.json:');
            verdadero(!preg_match('/PHP (Fatal|Warning|Notice|Deprecated)|Stack trace/', $r[1]), "$script: avisos de PHP: " . $r[1]);
        }
    }
};

$pruebas['revisar-auto: si la cita deja de estar verificada, su «correcto» pasa a «dudoso»'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos()], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), '1 fila(s)');
    escribirJson($dir . '/datos/dinamicos/citas.json', ['citas' => [citaConExtractos(['estado' => 'sin-verificar'])]]);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), 'OBSOLETA');
    verdadero(!isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|cita|spa-t1']), 'ya no tenía que aprobar');
};

$pruebas['revisar-auto: una ficha con fuentes mal formadas no rompe el script, da «dudoso»'] = function (): void {
    foreach ([['fuentes' => 'x'], ['fuentes' => ['x', ['nombre' => 'sin url']]]] as $cambios) {
        $dir = proyectoConCitas([citaConExtractos($cambios)], EXTRACTOS_BUENOS);
        $r = correr($dir . '/bin/revisar-auto.php');
        pasa($r, 'dudoso');
        verdadero(!preg_match('/Warning|Notice|Deprecated|Fatal/', $r[1]), 'avisos de PHP: ' . $r[1]);
    }
};
