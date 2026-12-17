<?php

declare(strict_types=1);

/** render.php: piezas, juego y qué citas se generan. */

$pruebas['render --comprobar falla si un archivo cambia o sobra, y pasa tras regenerar'] = function (): void {
    $dir = proyecto();
    file_put_contents($dir . '/generado/piezas/ejemplos/spa-1.correo.html', 'x', FILE_APPEND);
    file_put_contents($dir . '/generado/piezas/ejemplos/suelto.html', 'x');
    $r = correr($dir . '/bin/render.php', ['--comprobar']);
    rechaza($r, 'spa-1.correo.html no está al día');
    verdadero(str_contains($r[1], 'suelto.html sobra'), 'no avisa del archivo sobrante: ' . $r[1]);
    pasa(correr($dir . '/bin/render.php'), 'Escritos');
    verdadero(!is_file($dir . '/generado/piezas/ejemplos/suelto.html'), 'no borró el archivo sobrante');
    pasa(correr($dir . '/bin/render.php', ['--comprobar']), 'al día');
};
$pruebas['render: el fragmento del correo no lleva estilos ni clases, enlaces, imágenes ni scripts'] = function (): void {
    $archivos = glob(RAIZ . '/generado/piezas/*/*.correo.html') ?: [];
    verdadero(count($archivos) >= 6, 'debía haber al menos 6 fragmentos de correo');
    foreach ($archivos as $ruta) {
        $html = (string) file_get_contents($ruta);
        foreach (['<style', 'class=', 'http', '<script', '<img', 'url('] as $prohibido) {
            verdadero(!str_contains($html, $prohibido), basename($ruta) . ' lleva ' . $prohibido);
        }
        verdadero(str_contains($html, 'style="'), basename($ruta) . ' no lleva estilos en línea');
    }
};
$pruebas['render rechaza una palabra etiquetada que no está en el texto'] = function (): void {
    romperFrase('render.php', static function (array $f): array {
        $f['palabras'][1][0] = 'gato';
        return $f;
    }, 'no aparece en el texto');
};
$pruebas['render: los fragmentos del sitio llevan lang y la categoría de cada palabra'] = function (): void {
    $html = (string) file_get_contents(RAIZ . '/generado/piezas/ejemplos/spa-1.sitio.html');
    verdadero(str_contains($html, 'lang="es"'), 'falta lang="es"');
    verdadero(str_contains($html, 'data-c="NOUN"') && str_contains($html, 'data-c="VERB"'), 'faltan las categorías');
    verdadero(str_contains($html, 'Frase de prueba; no es una cita.'), 'falta el aviso de que no es una cita');
};

// «Adivina la categoría»: lo que se puede comprobar sin un navegador. El comportamiento (pulsar, teclado, leyenda
// que se llena) se probó a mano en Chromium; ver README.md.
function fragmentoDeJuego(string $id = 'spa-2'): string
{
    return (string) file_get_contents(RAIZ . "/generado/piezas/ejemplos/$id.juego.html");
}

$pruebas['juego: hay una palabra .jw por cada palabra etiquetada (sin la puntuación) y una entrada de leyenda por categoría'] = function (): void {
    $ejemplos = leerJson(RAIZ . '/datos/estaticos/ejemplos.json');
    $n = 0;
    foreach ($ejemplos['ejemplos'] as $e) {
        foreach ($e['frases'] as $f) {
            $html = fragmentoDeJuego($f['id']);
            $palabras = array_filter($f['palabras'], static fn (array $p): bool => $p[1] !== 'PUNCT');
            $categorias = array_unique(array_column($palabras, 1));
            igual(count($palabras), substr_count($html, 'class="w jw"'));
            igual(count($categorias), substr_count($html, '<li data-c="'));
            igual(count($categorias), substr_count($html, 'class="w jm"'));
            $n++;
        }
    }
    verdadero($n >= 6, 'debía probar al menos 6 frases');
};
$pruebas['juego: sin JavaScript no se oculta nada (la ayuda y los controles esperan al script; nada finge ser un botón)'] = function (): void {
    $html = fragmentoDeJuego();
    verdadero(str_contains($html, 'class="jayuda" lang="es" hidden'), 'la ayuda debe llevar hidden hasta que haya script');
    verdadero(str_contains($html, 'class="jbar" lang="es" hidden'), 'los controles deben llevar hidden hasta que haya script');
    foreach (['aria-pressed', 'role="button"', 'tabindex', 'aria-label', 'class="citas-pos citas-pos-juego js'] as $prohibido) {
        verdadero(!str_contains($html, $prohibido), "el HTML estático no debe llevar $prohibido: lo pone el script");
    }
    verdadero(!preg_match('/<li[^>]*\shidden/', $html), 'la leyenda debe verse completa sin script');
};
$pruebas['juego: no regala la respuesta con un title, y la categoría de cada palabra va en data-nombre'] = function (): void {
    $html = fragmentoDeJuego();
    verdadero(!str_contains($html, 'title='), 'un title dejaría ver la categoría antes de descubrirla');
    verdadero(preg_match('/data-c="VERB"[^>]*data-nombre="verbo"/', $html) === 1, 'falta data-nombre="verbo" en la palabra de categoría VERB');
};
$pruebas['juego: la ayuda, la leyenda y los controles van en español y la frase en su idioma'] = function (): void {
    foreach (['spa-2' => 'es', 'eng-2' => 'en', 'deu-2' => 'de'] as $id => $lang) {
        $html = fragmentoDeJuego($id);
        verdadero(str_contains($html, "<figure class=\"citas-pos citas-pos-juego\" lang=\"$lang\">"), "$id: el fragmento debe llevar lang=\"$lang\"");
        foreach (['class="jayuda" lang="es"', 'class="jleyenda" lang="es"', 'class="jbar" lang="es"'] as $parte) {
            verdadero(str_contains($html, $parte), "$id: falta $parte");
        }
    }
};
$pruebas['juego: generado/piezas/ lleva la hoja y el script, iguales a las fuentes de web/, y el demo no carga nada externo'] = function (): void {
    igual(file_get_contents(RAIZ . '/web/juego.css'), file_get_contents(RAIZ . '/generado/piezas/citas-pos-juego.css'));
    igual(file_get_contents(RAIZ . '/web/juego.js'), file_get_contents(RAIZ . '/generado/piezas/citas-pos-juego.js'));
    $demo = (string) file_get_contents(RAIZ . '/generado/piezas/demo-juego.html');
    foreach (['src=', 'href=', 'http', '@import', 'url('] as $externo) {
        verdadero(!str_contains($demo, $externo), "el demo no debe llevar $externo");
    }
    verdadero(substr_count($demo, '<figure class="citas-pos citas-pos-juego"') >= 6, 'el demo debe traer todas las frases');
};
$pruebas['juego: el JavaScript es válido (si hay node)'] = function (): void {
    exec('command -v node 2>/dev/null', $salida, $codigo);
    if ($codigo !== 0) {
        return;
    }
    $r = correr_node(RAIZ . '/web/juego.js');
    verdadero($r[0] === 0, 'node --check falló: ' . $r[1]);
};
$pruebas['render rechaza un juego.js que cierre el script del demo'] = function (): void {
    $dir = proyecto();
    file_put_contents($dir . '/web/juego.js', "\n// </script>\n", FILE_APPEND);
    rechaza(correr($dir . '/bin/render.php'), 'no puede contener');
};

// La puerta de revisión: una cita real solo sale con su texto y sus etiquetas aprobados.
/** @return array{string, array<string, mixed>} */
function proyectoConCita(): array
{
    $dir = proyecto();
    // Solo la cita de prueba: las citas reales verificadas también esperan su revisión y saldrían en el aviso.
    $c = ['citas' => [verificada('spa-v1', ['texto' => "Una frase de prueba con\nseis palabras", 'etiquetas' => ETIQUETAS_DE_PRUEBA])]];
    escribirJson($dir . '/datos/dinamicos/citas.json', $c);
    return [$dir, $c];
}

$casosDePuerta = [
    'sin ninguna revisión' => ['', false],
    'con solo la revisión del texto' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\n", false],
    'con solo la revisión de las etiquetas' => ["spa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\n", false],
    'con una revisión dudosa en el texto' => ["spa,cita,spa-v1,dudoso,Ana,2026-10-26,duda\nspa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\n", false],
    'con una revisión «corregir» en las etiquetas' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,corregir,Ana,2026-10-26,cambiar algo\n", false],
    'con el «correcto» de un revisor y el «corregir» de otro sobre el mismo texto' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\nspa,cita,spa-v1,corregir,Bob,2026-10-27,la tilde no coincide con la edición\n", false],
    'con el «correcto» de un revisor y el «dudoso» de otro sobre las etiquetas' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,dudoso,Bob,2026-10-27,¿«se» es PRON?\n", false],
    'con las dos aprobadas como correctas' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\n", true],
    'con las dos aprobadas, una de ellas ya corregida' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,corregido,Ana,2026-10-26,\n", true],
];
foreach ($casosDePuerta as $nombre => [$filas, $sale]) {
    $pruebas["render " . ($sale ? 'genera' : 'no genera') . " una cita verificada $nombre"] = function () use ($filas, $sale): void {
        [$dir] = proyectoConCita();
        file_put_contents($dir . '/datos/dinamicos/revisiones.csv', $filas, FILE_APPEND);
        $r = correr($dir . '/bin/render.php');
        pasa($r);
        $hay = is_file($dir . '/generado/piezas/citas/spa-v1.sitio.html') && is_file($dir . '/generado/piezas/citas/spa-v1.correo.html') && is_file($dir . '/generado/piezas/citas/spa-v1.juego.html');
        if ($sale) {
            verdadero($hay, 'debía generar la cita y no lo hizo: ' . $r[1]);
            $sitio = (string) file_get_contents($dir . '/generado/piezas/citas/spa-v1.sitio.html');
            verdadero(str_contains($sitio, '— Autora de Prueba, <i>Obra de Prueba</i>'), 'falta el autor y la obra: ' . $sitio);
            verdadero(str_contains($sitio, '<br>'), 'el salto de verso no pasó a <br>');
            verdadero(!str_contains($r[1], 'falta su revisión'), 'no debía avisar de revisión pendiente');
        } else {
            verdadero(!$hay, 'generó una cita sin revisión completa');
            verdadero(str_contains($r[1], 'falta su revisión en datos/dinamicos/revisiones.csv: spa-v1'), 'no avisó de la revisión pendiente: ' . $r[1]);
        }
    };
}
$pruebas['render no genera una cita sin verificar aunque tenga todas las revisiones'] = function (): void {
    $dir = proyecto();
    $c = leerJson($dir . '/datos/dinamicos/citas.json');
    $c['citas'][] = cita('spa-s9', ['texto' => 'Una frase de prueba con seis palabras', 'etiquetas' => ETIQUETAS_DE_PRUEBA]);
    escribirJson($dir . '/datos/dinamicos/citas.json', $c);
    file_put_contents($dir . '/datos/dinamicos/revisiones.csv', "spa,cita,spa-s9,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-s9,correcto,Ana,2026-10-26,\n", FILE_APPEND);
    pasa(correr($dir . '/bin/render.php'));
    verdadero(!is_file($dir . '/generado/piezas/citas/spa-s9.sitio.html'), 'generó una cita que no está verificada');
    verdadero(!is_file($dir . '/generado/piezas/citas/spa-s9.juego.html'), 'generó el juego de una cita que no está verificada');
};

