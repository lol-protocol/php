<?php

declare(strict_types=1);

/** segundo-etiquetador.php: el etiquetador de ../etiquetador-pos/ como segundo etiquetador del revisor automático. */

const CARPETA_ETIQUETADOR_REAL = RAIZ . '/../etiquetador-pos';

/**
 * Un etiquetador falso, con la misma forma que el de verdad (etiquetar.py y modelo/spa.json.gz), para probar lo que el
 * script hace con cada salida sin depender del modelo. Por omisión etiqueta cada trozo separado por espacios como NOUN
 * y parte «del» en «de» + «el», como el de verdad.
 */
function etiquetadorFalso(string $cuerpo = ''): string
{
    $dir = temporal();
    mkdir($dir . '/modelo');
    file_put_contents($dir . '/modelo/spa.json.gz', 'modelo de prueba');
    $cuerpo = $cuerpo !== '' ? $cuerpo : <<<'PY'
        tokens = []
        for m in re.finditer(r"\S+", texto):
            palabras = [{"forma": "de", "upos": "ADP"}, {"forma": "el", "upos": "DET"}] if m.group() == "del" else [{"forma": m.group(), "upos": "NOUN"}]
            tokens.append({"texto": m.group(), "inicio": m.start(), "fin": m.end(), "palabras": palabras})
        print(json.dumps([tokens], ensure_ascii=False))
        PY;
    file_put_contents($dir . '/etiquetar.py', "import json, re, sys\nassert sys.argv[1:] == ['--formato', 'json'], sys.argv\ntexto = sys.stdin.read()\n" . $cuerpo . "\n");
    return $dir;
}

/** @param list<array<string, mixed>> $citas */
function proyectoParaSegundo(array $citas = []): string
{
    $dir = proyecto();
    escribirJson($dir . '/datos/dinamicos/citas.json', ['citas' => $citas]);
    @unlink($dir . '/datos/dinamicos/segundo-etiquetador.json');
    return $dir;
}

/** @return array<string, mixed> */
function segundoGuardado(string $dir): array
{
    return leerJson($dir . '/datos/dinamicos/segundo-etiquetador.json');
}

$pruebas['segundo-etiquetador: etiqueta las citas en español con texto y las frases de prueba en español, y nada más'] = function (): void {
    $dir = proyectoParaSegundo([
        cita('spa-t1', ['texto' => 'Una frase con texto']),
        cita('spa-t2'),                                       // sin texto
        cita('eng-t1', ['idioma' => 'eng', 'texto' => 'An English line']),
    ]);
    $falso = etiquetadorFalso();
    pasa(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $falso]), 'escrito (3 frases)');
    $segundo = segundoGuardado($dir);
    igual(['spa-t1', 'spa-1', 'spa-2'], array_keys($segundo['etiquetas']));
    igual([['Una', 'NOUN'], ['frase', 'NOUN'], ['con', 'NOUN'], ['texto', 'NOUN']], $segundo['etiquetas']['spa-t1']);
    verdadero(str_starts_with($segundo['herramienta'], 'etiquetador-pos (modelo spa.json.gz, sha256 '), $segundo['herramienta']);
    igual([], $segundo['contracciones']);
    pasa(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $falso, '--comprobar']), 'está al día (3 frases)');
    pasa(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $falso]), 'ya estaba al día');
};

$pruebas['segundo-etiquetador: --comprobar falla si cambia una frase o el modelo, y no escribe nada'] = function (): void {
    $dir = proyectoParaSegundo([cita('spa-t1', ['texto' => 'Una frase con texto'])]);
    $falso = etiquetadorFalso();
    rechaza(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $falso, '--comprobar']), 'no está al día');
    verdadero(!is_file($dir . '/datos/dinamicos/segundo-etiquetador.json'), '--comprobar no tenía que escribir');
    pasa(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $falso]), 'escrito');
    escribirJson($dir . '/datos/dinamicos/citas.json', ['citas' => [cita('spa-t1', ['texto' => 'Otra frase con texto'])]]);
    rechaza(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $falso, '--comprobar']), 'no está al día');
    pasa(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $falso]), 'escrito');
    file_put_contents($falso . '/modelo/spa.json.gz', 'otro modelo');
    rechaza(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $falso, '--comprobar']), 'no está al día');
};

$pruebas['segundo-etiquetador: una contracción queda entera, con la categoría de su primera palabra, y se anota'] = function (): void {
    $dir = proyectoParaSegundo([cita('spa-t1', ['texto' => 'Vino del mar'])]);
    $r = correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . etiquetadorFalso()]);
    pasa($r, 'CONTRACCIÓN  spa-t1: «del» (de ADP + el DET): se compara como ADP');
    $segundo = segundoGuardado($dir);
    igual([['Vino', 'NOUN'], ['del', 'ADP'], ['mar', 'NOUN']], $segundo['etiquetas']['spa-t1']);
    igual(['spa-t1' => ['«del» (de ADP + el DET): se compara como ADP']], $segundo['contracciones']);
};

$pruebas['segundo-etiquetador: muestra el acuerdo con las etiquetas a mano'] = function (): void {
    $dir = proyectoParaSegundo([cita('spa-t1', ['texto' => 'Una frase de prueba con seis palabras', 'etiquetas' => ETIQUETAS_DE_PRUEBA])]);
    $r = correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . etiquetadorFalso()]);
    pasa($r, 'ACUERDO  spa-t1: 42.9 % de acuerdo con etiquetador-pos'); // frase, prueba y palabras son NOUN: 3 de 7
};

$pruebas['segundo-etiquetador: si el etiquetador falla, devuelve otra cosa o no está, sale con 1 y no escribe'] = function (): void {
    $casos = [
        'sale con error' => [etiquetadorFalso("sys.stderr.write('se rompió')\nsys.exit(3)"), 'salió con código 3: se rompió'],
        'no devuelve JSON' => [etiquetadorFalso("print('hola')"), 'no devolvió JSON'],
        'una palabra que no está en el texto' => [etiquetadorFalso('print(json.dumps([[{"texto": "otra", "palabras": [{"forma": "otra", "upos": "NOUN"}]}]]))'), 'no aparece en el texto'],
        'deja texto sin etiquetar' => [etiquetadorFalso('print(json.dumps([[{"texto": "Una", "palabras": [{"forma": "Una", "upos": "DET"}]}]]))'), 'queda texto sin etiquetar'],
        'una categoría que no es UPOS' => [etiquetadorFalso('print(json.dumps([[{"texto": "Una", "palabras": [{"forma": "Una", "upos": "ART"}]}]]))'), 'no es UPOS'],
        'no hay etiquetador' => ['/no/existe', 'No encuentro el etiquetador'],
    ];
    foreach ($casos as $nombre => [$carpeta, $trozo]) {
        $dir = proyectoParaSegundo([cita('spa-t1', ['texto' => 'Una frase'])]);
        $r = correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $carpeta]);
        verdadero($r[0] === 1 && str_contains($r[1], $trozo), "$nombre: " . $r[1]);
        verdadero(!is_file($dir . '/datos/dinamicos/segundo-etiquetador.json'), "$nombre: no tenía que escribir");
    }
};

$pruebas['segundo-etiquetador: no se queda esperando si el etiquetador escribe mucho en errores'] = function (): void {
    // Antes se leía la salida y después los errores: con más de ~64 KB en errores, los dos procesos se esperaban para siempre.
    $falso = etiquetadorFalso(<<<'PY'
        sys.stderr.write("x" * 300000)
        sys.stderr.flush()
        tokens = [{"texto": m.group(), "inicio": m.start(), "fin": m.end(), "palabras": [{"forma": m.group(), "upos": "NOUN"}]} for m in re.finditer(r"\S+", texto)]
        print(json.dumps([tokens], ensure_ascii=False))
        PY);
    $dir = proyectoParaSegundo([cita('spa-t1', ['texto' => 'Una frase'])]);
    pasa(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $falso, '--segundos=20']), 'escrito');
};

$pruebas['segundo-etiquetador: para el etiquetador si tarda más de --segundos, sale con 1 y no escribe'] = function (): void {
    $falso = etiquetadorFalso("import time\ntime.sleep(30)");
    $dir = proyectoParaSegundo([cita('spa-t1', ['texto' => 'Una frase'])]);
    $inicio = microtime(true);
    $r = correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . $falso, '--segundos=1']);
    verdadero($r[0] === 1 && str_contains($r[1], 'no terminó en 1 s'), $r[1]);
    verdadero(microtime(true) - $inicio < 15, 'tenía que pararlo en cerca de 1 s');
    verdadero(!is_file($dir . '/datos/dinamicos/segundo-etiquetador.json'), 'no tenía que escribir');
};

$pruebas['segundo-etiquetador: rechaza argumentos desconocidos o vacíos'] = function (): void {
    foreach (['--segundos=', '--segundos=0', '--segundos=abc', '--segundos=3601', '--segundos=-5'] as $malo) {
        rechaza(correr(RAIZ . '/bin/segundo-etiquetador.php', [$malo]), 'inválido');
    }
    rechaza(correr(RAIZ . '/bin/segundo-etiquetador.php', ['--nada']), 'ERROR  Argumento desconocido');
    rechaza(correr(RAIZ . '/bin/segundo-etiquetador.php', ['--etiquetador=']), 'inválido');
    rechaza(correr(RAIZ . '/bin/segundo-etiquetador.php', ['--python=']), 'inválido');
};

$pruebas['segundo-etiquetador: con el etiquetador de verdad, el revisor automático aprueba las etiquetas de una cita verificada'] = function (): void {
    $dir = proyectoConCitaRevisable();
    @unlink($dir . '/datos/dinamicos/segundo-etiquetador.json');
    pasa(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . CARPETA_ETIQUETADOR_REAL]), 'ACUERDO  spa-t1: 100.0 % de acuerdo');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), '2 fila(s)');
    $filas = array_column(array_map(static fn (array $p): array => $p[1], leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas']), null, 1);
    igual('correcto', $filas['etiquetas'][3]);
    verdadero(str_contains($filas['etiquetas'][6], '100.0 % de acuerdo con etiquetador-pos (modelo spa.json.gz, sha256 '), $filas['etiquetas'][6]);
    pasa(correr($dir . '/bin/comprobar-revisiones.php'), 'Registro correcto');
};

$pruebas['segundo-etiquetador: con el etiquetador de verdad, una etiqueta a mano distinta baja el acuerdo y el revisor da «dudoso»'] = function (): void {
    $aMano = ETIQUETAS_DE_PRUEBA;
    $aMano[1][1] = 'VERB';                                   // «frase» como verbo: el etiquetador dice NOUN
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => $aMano])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/segundo-etiquetador.php', ['--etiquetador=' . CARPETA_ETIQUETADOR_REAL]), '85.7 % de acuerdo');
    $r = correr($dir . '/bin/revisar-auto.php');
    pasa($r, 'dudoso. 85.7 % de acuerdo con etiquetador-pos');
    verdadero(str_contains($r[1], 'frase (VERB / NOUN)'), $r[1]);
};

$pruebas['revisar-auto: un segundo-etiquetador.json con etiquetas mal formadas se rechaza con su ruta, sin avisos de PHP'] = function (): void {
    foreach ([['spa-c1' => 'x'], ['spa-c1' => [['uno']]], ['spa-c1' => [[1, 'NOUN']]], ['spa-c1' => ['a' => ['x', 'NOUN']]]] as $etiquetas) {
        $dir = proyecto();
        $ruta = $dir . '/datos/dinamicos/segundo-etiquetador.json';
        $segundo = leerJson($ruta);
        $segundo['etiquetas'] = $etiquetas;
        escribirJson($ruta, $segundo);
        foreach (['--comprobar', '--escribir'] as $modo) {
            rechaza(correr($dir . '/bin/revisar-auto.php', [$modo]), 'segundo-etiquetador.json:');
        }
    }
};
