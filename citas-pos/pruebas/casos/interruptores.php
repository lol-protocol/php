<?php

declare(strict_types=1);

/** render.php --interruptores y los canales. */

// --- render.php --interruptores: solo los canales que el interruptor pos.citas tiene encendidos -----------------


/**
 * Una carpeta de interruptores de prueba: el código y el catálogo copiados, con el estado que se pida.
 *
 * @param array<string, bool> $estado
 */
function interruptoresDePrueba(array $estado): string
{
    $dir = temporal() . '/interruptores';
    mkdir($dir . '/src', 0775, true);
    mkdir($dir . '/var', 0775, true);
    $origen = RAIZ . '/../interruptores';
    copy($origen . '/catalogo.json', $dir . '/catalogo.json');
    // Todo el código de interruptores: la clase carga sus módulos hermanos, así que no se listan a mano.
    foreach (glob($origen . '/src/*.php') ?: [] as $archivo) {
        copy($archivo, $dir . '/src/' . basename($archivo));
    }
    file_put_contents($dir . '/var/estado.json', json_encode($estado));
    return $dir;
}

/** @return list<string> rutas relativas de todos los archivos bajo $dir, ordenadas */
function archivosBajo(string $dir): array
{
    if (!is_dir($dir)) {
        return [];
    }
    $r = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile()) {
            $r[] = substr($f->getPathname(), strlen($dir) + 1);
        }
    }
    sort($r);
    return $r;
}

$pruebas['render --interruptores: solo escribe los canales encendidos'] = function (): void {
    $int = interruptoresDePrueba(['pos.citas' => true, 'pos.citas:sitio' => true]);
    $out = temporal() . '/generado/piezas';
    pasa(correr(RAIZ . '/bin/render.php', ['--interruptores=' . $int, '--destino=' . $out]), 'canales: sitio');
    $archivos = archivosBajo($out);
    verdadero($archivos !== [], 'tenía que escribir las piezas del sitio');
    foreach ($archivos as $a) {
        verdadero($a === 'citas-pos.css' || str_ends_with($a, '.sitio.html'), "«{$a}» no es del sitio");
    }
};

$pruebas['render --interruptores: el juego se lleva sus archivos y la hoja del sitio'] = function (): void {
    $int = interruptoresDePrueba(['pos.citas' => true, 'pos.citas:juego' => true]);
    $out = temporal() . '/generado/piezas';
    pasa(correr(RAIZ . '/bin/render.php', ['--interruptores=' . $int, '--destino=' . $out]), 'canales: juego');
    $archivos = archivosBajo($out);
    foreach (['citas-pos.css', 'citas-pos-juego.css', 'citas-pos-juego.js', 'demo-juego.html'] as $esperado) {
        verdadero(in_array($esperado, $archivos, true), "falta $esperado");
    }
    foreach ($archivos as $a) {
        verdadero(!str_ends_with($a, '.correo.html') && !str_ends_with($a, '.sitio.html'), "«{$a}» no es del juego");
    }
};

$pruebas['render --interruptores: con el interruptor de fábrica (pos.citas apagada) no sale nada'] = function (): void {
    $int = interruptoresDePrueba([]);
    $out = temporal() . '/generado/piezas';
    pasa(correr(RAIZ . '/bin/render.php', ['--interruptores=' . $int, '--destino=' . $out]), 'ninguno');
    igual([], archivosBajo($out));
};

$pruebas['render --interruptores: lo que quedó de un canal ya apagado se quita'] = function (): void {
    $out = temporal() . '/generado/piezas';
    $dosCanales = interruptoresDePrueba(['pos.citas' => true, 'pos.citas:sitio' => true, 'pos.citas:correo' => true]);
    pasa(correr(RAIZ . '/bin/render.php', ['--interruptores=' . $dosCanales, '--destino=' . $out]));
    verdadero(count(array_filter(archivosBajo($out), fn (string $a): bool => str_ends_with($a, '.correo.html'))) > 0, 'primero tenía que haber correo');
    $soloSitio = interruptoresDePrueba(['pos.citas' => true, 'pos.citas:sitio' => true]);
    pasa(correr(RAIZ . '/bin/render.php', ['--interruptores=' . $soloSitio, '--destino=' . $out]));
    igual([], array_values(array_filter(archivosBajo($out), fn (string $a): bool => str_ends_with($a, '.correo.html'))));
};

$pruebas['render --interruptores exige otra carpeta de salida y no toca generado/piezas/'] = function (): void {
    $dir = proyecto();
    $antes = archivosBajo($dir . '/generado/piezas');
    $int = interruptoresDePrueba(['pos.citas' => true]);
    [$codigo, $texto] = correr($dir . '/bin/render.php', ['--interruptores=' . $int]);
    igual(2, $codigo);
    verdadero(str_contains($texto, '--destino'), 'no dice que falta --destino: ' . $texto);
    [$codigo] = correr($dir . '/bin/render.php', ['--interruptores=' . $int, '--destino=' . $dir . '/generado/piezas']);
    igual(2, $codigo);
    igual($antes, archivosBajo($dir . '/generado/piezas'));
};

$pruebas['render --interruptores no se combina con --comprobar ni con --destino en --comprobar'] = function (): void {
    $int = interruptoresDePrueba([]);
    [$codigo, $texto] = correr(RAIZ . '/bin/render.php', ['--comprobar', '--interruptores=' . $int, '--destino=' . temporal()]);
    igual(2, $codigo);
    verdadero(str_contains($texto, '--comprobar'), $texto);
    [$codigo] = correr(RAIZ . '/bin/render.php', ['--comprobar', '--destino=' . temporal()]);
    igual(2, $codigo);
};

$pruebas['render: --interruptores= o --destino= sin carpeta se rechazan con el uso, sin escribir nada'] = function (): void {
    foreach (['--interruptores=', '--destino='] as $vacio) {
        [$codigo, $texto] = correr(RAIZ . '/bin/render.php', [$vacio]);
        igual(2, $codigo);
        verdadero(str_contains($texto, 'necesitan una carpeta'), $texto);
    }
};

$pruebas['render rechaza un argumento desconocido en vez de escribir las piezas'] = function (): void {
    $dir = proyecto();
    borrar($dir . '/generado/piezas');
    [$codigo, $texto] = correr($dir . '/bin/render.php', ['--comprobr']);
    igual(2, $codigo);
    verdadero(str_contains($texto, 'ERROR  Argumento desconocido o inválido: --comprobr'), $texto);
    verdadero(!is_dir($dir . '/generado/piezas'), 'escribió las piezas aunque el argumento no valía');
};

$pruebas['render --interruptores: un interruptor que no se puede leer corta antes de escribir'] = function (): void {
    $out = temporal() . '/generado/piezas';
    [$codigo, $texto] = correr(RAIZ . '/bin/render.php', ['--interruptores=/no/existe', '--destino=' . $out]);
    igual(2, $codigo);
    verdadero(str_contains($texto, 'interruptores'), $texto);
    verdadero(!is_dir($out), 'no tenía que crear la salida');
};

$pruebas['filtrarPorCanales: un archivo que no es de ningún canal es un error'] = function (): void {
    $lanzo = false;
    try {
        filtrarPorCanales(['nuevo-tipo.txt' => 'x'], ['sitio']);
    } catch (RuntimeException $e) {
        $lanzo = str_contains($e->getMessage(), 'ningún canal');
    }
    verdadero($lanzo, 'tenía que lanzar RuntimeException');
    igual(['a.sitio.html' => '1', 'citas-pos.css' => '2'], filtrarPorCanales(['a.sitio.html' => '1', 'b.correo.html' => '3', 'citas-pos.css' => '2'], ['sitio']));
};

$pruebas['render: con un destino que no se puede escribir falla con un error, no con avisos de PHP y «Escritos»'] = function (): void {
    $archivo = temporal() . '/archivo';
    file_put_contents($archivo, 'x');
    $r = correr(RAIZ . '/bin/render.php', ['--destino=' . $archivo]);
    rechaza($r, 'no se pudo');
    verdadero(!str_contains($r[1], 'Escritos'), 'dijo que escribió: ' . $r[1]);
};

$pruebas['render --destino: no borra lo que no es una pieza'] = function (): void {
    $out = temporal() . '/salida';
    mkdir($out);
    file_put_contents($out . '/notas.txt', 'mías');
    file_put_contents($out . '/vieja.sitio.html', 'sobra');
    pasa(correr(RAIZ . '/bin/render.php', ['--destino=' . $out]), 'Escritos');
    igual('mías', (string) file_get_contents($out . '/notas.txt'));
    verdadero(!is_file($out . '/vieja.sitio.html'), 'una pieza que ya no se genera debía borrarse');
};
