<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: la sangría con espacios de Unicode, las comillas de las citas en cada idioma, el .env a medio
 * completar y bin/preparar-gutenberg.php cuando el archivo ya existe.
 */

use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Gutenberg;
use ChatLibros\Libros\Libro;
use ChatLibros\Rutas;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;

echo "Sangrías, comillas de las citas, .env y libros preparados\n";
$raizProyecto = Rutas::raiz();

comprobar('Lineas::recortar quita también los espacios de Unicode, y un texto que no es UTF-8 no se pierde',
    Lineas::recortar("　\u{a0}\t hola　mundo 　\n") === 'hola　mundo' && Lineas::recortar(" \xC3 ") === "\xC3" && Lineas::recortar('　') === '');
$libroSangrado = Libro::desdeTexto("　标题：红楼梦\n语言：zh\n\n　第一章 开始\n\n　　钟表匠在黎明打开了商店。\n　\n　　孩子们取笑他。\n\n第２章 海港\n\n　　托马斯坐火车。\n");
comprobar('un .txt en chino sangrado con «　» conserva título, capítulos (también con cifras anchas) y párrafos',
    $libroSangrado->titulo === '红楼梦' && $libroSangrado->pasajes === [
        ['capitulo' => '第一章 开始', 'texto' => '钟表匠在黎明打开了商店。'],
        ['capitulo' => '第一章 开始', 'texto' => '孩子们取笑他。'],
        ['capitulo' => '第２章 海港', 'texto' => '托马斯坐火车。'],
    ]);
comprobar('Gutenberg también lee capítulos y párrafos sangrados con «　»', Gutenberg::convertir(
    "*** START OF THE PROJECT GUTENBERG EBOOK X ***\n\n　第一回\n\n　　他来了。\n　\n　　他走了。\n\n*** END OF THE PROJECT GUTENBERG EBOOK X ***")['capitulos'] === 1);

$libroIngles = Libro::desdeTexto("Language: en\n\nChapter 1\n\nThe clockmaker opened the shop at dawn.");
comprobar('un libro corto se cita con las comillas de su idioma', str_ends_with((new Conversador($libroIngles))->responder('Who opened the shop, the clockmaker?'), '— [Chapter 1] “The clockmaker opened the shop at dawn.”'));
comprobar('en chino y japonés, un pasaje no va entre las comillas de los títulos',
    Idioma::cargar('zh')->citarPasaje('x') === '“x”' && Idioma::cargar('ja')->citarPasaje('x') === '「x」'
    && Idioma::cargar('zh')->citar('x') === '《x》' && Idioma::cargar('es')->citarPasaje('x') === '«x»');

// El .env se lee como datos: con «source», un <<COMPLETAR_…>> daba un error de sintaxis de bash
$carpetaEnv = carpeta_temporal('env');
mkdir("$carpetaEnv/despliegue");
mkdir("$carpetaEnv/falsos");
copy("$raizProyecto/despliegue/desplegar-vps.sh", "$carpetaEnv/despliegue/desplegar-vps.sh");
file_put_contents("$carpetaEnv/falsos/rsync", "#!/bin/sh\necho \"rsync \$*\"\n");
chmod("$carpetaEnv/falsos/rsync", 0755);
$simular = static function (string $env) use ($carpetaEnv): string {
    file_put_contents("$carpetaEnv/.env", $env);
    return (string) shell_exec('PATH=' . escapeshellarg("$carpetaEnv/falsos") . ':$PATH bash ' . escapeshellarg("$carpetaEnv/despliegue/desplegar-vps.sh") . ' 2>&1; echo "codigo=$?"');
};
$envEjemplo = (string) file_get_contents("$raizProyecto/.env.ejemplo");
comprobar('desplegar-vps.sh con .env.ejemplo sin completar dice qué falta', $simular($envEjemplo) === "Completa VPS_USUARIO en .env.\ncodigo=1\n");
$simulado = $simular("ANTHROPIC_API_KEY=<<COMPLETAR_ANTHROPIC_API_KEY>>\r\nexport VPS_USUARIO=\"u\"\r\nVPS_HOST=h # casa\r\nVPS_PUERTO=22\r\nVPS_RUTA='~/chat/'");
comprobar('desplegar-vps.sh no necesita la clave, y entiende comillas, comentarios, \r, «export» y «~/»',
    str_contains($simulado, "u@h:chat/\n") && str_contains($simulado, 'ssh -p 22 ') && str_ends_with($simulado, "codigo=0\n"), $simulado);
$rutasMalas = array_filter(['~', '~/', '/', '//', '.', '/root', '/home', '/home/u', '/home/u/'], static fn (string $ruta): bool => $simular("VPS_USUARIO=u\nVPS_HOST=h\nVPS_PUERTO=22\nVPS_RUTA=$ruta\n")
    !== "VPS_RUTA debe ser una carpeta propia, como ~/chat-con-libros.\ncodigo=1\n");
$rutasRaras = array_filter(['x/..', '../x', 'a/../b', '~/../x', '$HOME/chat', "/srv/a'b"], static fn (string $ruta): bool => !str_starts_with($simular("VPS_USUARIO=u\nVPS_HOST=h\nVPS_PUERTO=22\nVPS_RUTA=$ruta\n"), 'VPS_RUTA no puede llevar «..», «$»'));
comprobar('desplegar-vps.sh no acepta «..», «$» ni comillas en la ruta', $rutasRaras === [], implode(' ', $rutasRaras));
comprobar('desplegar-vps.sh no acepta la carpeta personal ni la raíz del VPS: ahí no habría respaldo', $rutasMalas === [], implode(' ', $rutasMalas));

$carpetaLibros = $raizProyecto . '/' . Rutas::MIS_LIBROS;
$habiaCarpeta = is_dir($carpetaLibros);
$tituloLargo = 'prueba-' . getmypid() . '-' . str_repeat('palabra-', 40);
$carpetaPreparar = carpeta_temporal('preparar');
file_put_contents("$carpetaPreparar/pg.txt", "Title: $tituloLargo\n\n*** START OF THE PROJECT GUTENBERG EBOOK X ***\n\nCHAPTER I\n\nHola.\n\n*** END OF THE PROJECT GUTENBERG EBOOK X ***\n");
$preparar = static function (string $mas = '') use ($raizProyecto, $carpetaPreparar): string {
    return (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$raizProyecto/bin/preparar-gutenberg.php") . ' ' . escapeshellarg("$carpetaPreparar/pg.txt") . "$mas 2>&1; echo \"codigo=\$?\"");
};
$primera = $preparar();
$preparado = $carpetaLibros . '/' . rtrim(mb_strcut($tituloLargo, 0, 200), '-') . '.txt';
comprobar('preparar-gutenberg.php acorta un título que no cabe en un nombre de archivo', is_file($preparado) && str_ends_with($primera, "codigo=0\n"), $primera);
$repetida = $preparar();
file_put_contents($preparado, 'corregido a mano');
$encima = $preparar();
comprobar('preparar-gutenberg.php repite sin quejarse, pero no pisa un libro corregido a mano',
    str_ends_with($repetida, "codigo=0\n") && str_contains($encima, 'Ya existe') && str_ends_with($encima, "codigo=1\n") && file_get_contents($preparado) === 'corregido a mano', $encima);
unlink($preparado);
if (!$habiaCarpeta) {
    rmdir($carpetaLibros);
}
comprobar('preparar-gutenberg.php avisa si sobra un argumento', str_contains($preparar(' - sobra'), 'Sobra un argumento: sobra'));
