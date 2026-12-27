<?php

declare(strict_types=1);

/** Guía de revisión, comprobar-paleta y prototipo.php. */

$pruebas['GUIA-REVISION.md: las filas de ejemplo del CSV pasan el validador del registro'] = function (): void {
    $guia = (string) file_get_contents(RAIZ . '/docs/GUIA-REVISION.md');
    verdadero(preg_match('/```csv\n(.+?)```/s', $guia, $m) === 1, 'no encuentra el bloque csv de la guía');
    $filas = preg_replace('/^[ \t]+/m', '', $m[1]);
    pasa(correrComprobarRevisiones((string) $filas), '2 fila(s)');
};

// Paleta, sobre una copia.
$cambiosDePaleta = [
    'un color con poco contraste' => [static function (array &$p): void {
        foreach ($p['categorias'] as &$c) {
            if ($c['codigo'] === 'NOUN') {
                $c['claro'] = '#9ec5e8';
            }
        }
    }, 'contraste'],
    'dos categorías con el mismo color' => [static function (array &$p): void {
        $adv = array_values(array_filter($p['categorias'], static fn (array $c): bool => $c['codigo'] === 'ADV'))[0]['claro'];
        foreach ($p['categorias'] as &$c) {
            if ($c['codigo'] === 'ADJ') {
                $c['claro'] = $adv;
            }
        }
    }, 'se parecen demasiado a simple vista'],
    'dos categorías con colores casi iguales, pero no idénticos' => [static function (array &$p): void {
        foreach ($p['categorias'] as &$c) {
            if ($c['codigo'] === 'ADJ') {
                $c['claro'] = '#667b1c'; // ADV es #4f7b1c: ΔE de unas unidades, lejos de los 18 exigidos
            }
        }
    }, 'se parecen demasiado a simple vista'],
    'dos grupos con la misma marca' => [static function (array &$p): void {
        $p['grupos']['verbal']['marca'] = $p['grupos']['nominal']['marca'];
    }, 'comparten la marca'],
    'una categoría que falta' => [static function (array &$p): void {
        $p['categorias'] = array_values(array_filter($p['categorias'], static fn (array $c): bool => $c['codigo'] !== 'X'));
    }, 'no son las 17 de UPOS'],
    'un color mal escrito' => [static function (array &$p): void {
        $p['categorias'][0]['oscuro'] = 'azul';
    }, 'no es #rrggbb'],
    'un grupo que no existe' => [static function (array &$p): void {
        $p['categorias'][0]['grupo'] = 'inventado';
    }, 'grupo desconocido'],
    'una marca que no existe' => [static function (array &$p): void {
        $p['grupos']['verbal']['marca'] = 'rayado';
    }, 'usa la marca desconocida «rayado»'],
    'un fondo mal escrito' => [static function (array &$p): void {
        $p['fondo']['claro'] = 'blanco';
    }, 'El fondo claro no es #rrggbb'],
];
foreach ($cambiosDePaleta as $nombre => [$cambio, $mensaje]) {
    $pruebas["comprobar-paleta rechaza $nombre"] = function () use ($cambio, $mensaje): void {
        $dir = proyecto();
        $paleta = leerJson($dir . '/datos/estaticos/paleta.json');
        $cambio($paleta);
        escribirJson($dir . '/datos/estaticos/paleta.json', $paleta);
        rechaza(correr($dir . '/bin/comprobar-paleta.php'), $mensaje);
    };
}

// Prototipo, sobre una copia.
$pruebas['prototipo rechaza una palabra etiquetada que no está en el texto'] = function (): void {
    romperFrase('prototipo.php', static function (array $f): array {
        $f['palabras'][1][0] = 'gato';
        return $f;
    }, 'no aparece en el texto');
};
$pruebas['prototipo rechaza texto sin etiquetar'] = function (): void {
    romperFrase('prototipo.php', static function (array $f): array {
        $f['texto'] = 'El gran perro pequeño lee despacio un libro rojo.';
        return $f;
    }, 'texto sin etiquetar');
};
$pruebas['prototipo rechaza una categoría desconocida'] = function (): void {
    romperFrase('prototipo.php', static function (array $f): array {
        $f['palabras'][1][1] = 'FOO';
        return $f;
    }, 'categoría desconocida');
};
$pruebas['prototipo --comprobar falla si el HTML guardado no está al día'] = function (): void {
    $dir = proyecto();
    file_put_contents($dir . '/generado/prototipo.html', 'x', FILE_APPEND);
    rechaza(correr($dir . '/bin/prototipo.php', ['--comprobar']), 'no está al día');
    pasa(correr($dir . '/bin/prototipo.php'), 'Escrito');
    pasa(correr($dir . '/bin/prototipo.php', ['--comprobar']), 'al día');
};

$pruebas['paleta.json con otra forma: comprobar-paleta, prototipo y render avisan, sin traza'] = function (): void {
    $cambios = [
        'sin fondo' => static function (array &$p): void { unset($p['fondo']); },
        'grupos que no es un objeto' => static function (array &$p): void { $p['grupos'] = 'x'; },
        'una categoría con un color que no es texto' => static function (array &$p): void { $p['categorias'][0]['claro'] = 5; },
        'categorías que no es una lista' => static function (array &$p): void { $p['categorias'] = ['a' => $p['categorias'][0]]; },
    ];
    foreach ($cambios as $cambio) {
        $dir = proyecto();
        $paleta = leerJson($dir . '/datos/estaticos/paleta.json');
        $cambio($paleta);
        escribirJson($dir . '/datos/estaticos/paleta.json', $paleta);
        foreach ([['comprobar-paleta.php', []], ['prototipo.php', ['--comprobar']], ['render.php', ['--comprobar']]] as [$script, $argumentos]) {
            rechaza(correr($dir . '/bin/' . $script, $argumentos), 'datos/estaticos/paleta.json:');
        }
    }
};

$pruebas['comprobar-paleta rechaza un argumento desconocido y un paleta.json ilegible, sin traza'] = function (): void {
    $dir = proyecto();
    rechaza(correr($dir . '/bin/comprobar-paleta.php', ['--listaa']), 'ERROR  Argumento desconocido o inválido: --listaa');
    file_put_contents($dir . '/datos/estaticos/paleta.json', '{');
    rechaza(correr($dir . '/bin/comprobar-paleta.php'), 'ERROR  ' . $dir . '/src/../datos/estaticos/paleta.json no es JSON válido');
};
$pruebas['prototipo rechaza un argumento desconocido en vez de escribir'] = function (): void {
    $dir = proyecto();
    unlink($dir . '/generado/prototipo.html');
    rechaza(correr($dir . '/bin/prototipo.php', ['--comprobr']), 'ERROR  Argumento desconocido o inválido: --comprobr');
    verdadero(!is_file($dir . '/generado/prototipo.html'), 'escribió el prototipo aunque el argumento no valía');
};

// Generador, sobre una copia.

$pruebas['la paleta rechaza un color con salto de línea al final'] = function (): void {
    $paleta = leerJson(RAIZ . '/datos/estaticos/paleta.json');
    $paleta['categorias'][0]['claro'] .= "\n";
    $errores = erroresDeEstructuraDePaleta($paleta, categoriasPorCodigo($paleta));
    verdadero(count(array_filter($errores, static fn (string $e): bool => str_contains($e, 'no es #rrggbb'))) === 1, implode(' | ', $errores));
};

$pruebas['un ejemplos.json mal formado se rechaza con su ruta, sin avisos de PHP, en los scripts que lo leen'] = function (): void {
    $cambios = [
        'ejemplos que no es una lista' => static function (array &$e): void { $e['ejemplos'] = 'x'; },
        'sin aviso' => static function (array &$e): void { unset($e['aviso']); },
        'un grupo sin html' => static function (array &$e): void { unset($e['ejemplos'][0]['html']); },
        'un grupo con frases que no es una lista' => static function (array &$e): void { $e['ejemplos'][0]['frases'] = ['a' => 1]; },
        'una frase sin id' => static function (array &$e): void { unset($e['ejemplos'][0]['frases'][0]['id']); },
        'una frase con el texto en un número' => static function (array &$e): void { $e['ejemplos'][0]['frases'][0]['texto'] = 5; },
        'unas palabras que no son pares' => static function (array &$e): void { $e['ejemplos'][0]['frases'][0]['palabras'] = [['uno']]; },
    ];
    foreach ($cambios as $cambio) {
        $dir = proyecto();
        $ejemplos = leerJson($dir . '/datos/estaticos/ejemplos.json');
        $cambio($ejemplos);
        escribirJson($dir . '/datos/estaticos/ejemplos.json', $ejemplos);
        foreach ([['prototipo.php', ['--comprobar']], ['render.php', ['--comprobar']], ['comprobar-revisiones.php', []], ['segundo-etiquetador.php', ['--comprobar']]] as [$script, $argumentos]) {
            rechaza(correr($dir . '/bin/' . $script, $argumentos), 'datos/estaticos/ejemplos.json:');
        }
    }
};

$pruebas['un idiomas.json mal formado se rechaza con su ruta, sin avisos de PHP, en los scripts que lo leen'] = function (): void {
    $cambios = [
        'idiomas que no es una lista' => static function (array &$d): void { $d['idiomas'] = 'x'; },
        'un idioma sin codigo' => static function (array &$d): void { unset($d['idiomas'][0]['codigo']); },
        'un codigo que es una lista' => static function (array &$d): void { $d['idiomas'][0]['codigo'] = ['spa']; },
        'un codigo2 que no es texto' => static function (array &$d): void { $d['idiomas'][0]['codigo2'] = 5; },
    ];
    foreach ($cambios as $cambio) {
        $dir = proyecto();
        $datos = leerJson($dir . '/datos/estaticos/idiomas.json');
        $cambio($datos);
        escribirJson($dir . '/datos/estaticos/idiomas.json', $datos);
        foreach ([['render.php', ['--comprobar']], ['comprobar-citas.php', []], ['comprobar-revisiones.php', []]] as [$script, $argumentos]) {
            rechaza(correr($dir . '/bin/' . $script, $argumentos), 'datos/estaticos/idiomas.json:');
        }
    }
};
