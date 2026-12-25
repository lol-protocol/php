<?php

declare(strict_types=1);

// Archivos: lo que comparten todos los archivos de var/ (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\Archivos;

// Archivos: lo que comparten todos los archivos de var/.
$dirArch = $tmp . '/archivos/anidada';
Archivos::crearCarpeta($dirArch);
comprobar('Archivos::carpeta crea carpetas anidadas y no falla si ya existen', is_dir($dirArch) && (function () use ($dirArch) { Archivos::crearCarpeta($dirArch); return true; })());
$rutaArch = $dirArch . '/datos.json';
Archivos::escribirAtomico($rutaArch, Archivos::aJson(['a' => 1]), 0640);
comprobar('escribirAtomico guarda el contenido con los permisos pedidos y sin temporales',
    json_decode((string) file_get_contents($rutaArch), true) === ['a' => 1] && (fileperms($rutaArch) & 0777) === 0640 && glob($rutaArch . '.*.tmp') === []);
comprobar('Archivos::json termina en salto de línea y no escapa el unicode', Archivos::aJson(['n' => 'ñ']) === "{\n    \"n\": \"ñ\"\n}\n");
comprobar('escribirAtomico en una carpeta que no existe lanza error y no deja temporales',
    lanza(fn () => Archivos::escribirAtomico($tmp . '/no-existe/x.json', '{}'), \RuntimeException::class) && glob($tmp . '/no-existe*') === []);
comprobar('conBloqueo devuelve lo que devuelve la acción', Archivos::conBloqueo($rutaArch, 'prueba', fn () => 42) === 42);
comprobar('conBloqueo suelta el bloqueo aunque la acción lance', (function () use ($rutaArch) {
    try {
        Archivos::conBloqueo($rutaArch, 'prueba', function (): void { throw new \LogicException('boom'); });
    } catch (\LogicException) {
    }
    $otro = fopen($rutaArch . '.lock', 'c');
    $libre = $otro !== false && flock($otro, LOCK_EX | LOCK_NB);
    if ($otro !== false) {
        fclose($otro);
    }
    return $libre;
})());
foreach (glob($dirArch . '/*') ?: [] as $archivo) {
    @unlink($archivo);
}
@rmdir($dirArch);
@rmdir($tmp . '/archivos');

comprobar('Archivos::texto quita los caracteres de control y corta al largo pedido', Archivos::limpiarTexto("ana\n\x00bel", 64) === 'anabel' && Archivos::limpiarTexto('abcdef', 3) === 'abc');
$cortado = Archivos::limpiarTexto('a' . str_repeat('á', 50), 80);
comprobar('Archivos::limpiarTexto no parte una tilde a la mitad: sigue siendo UTF-8 y json_encode lo acepta', mb_check_encoding($cortado, 'UTF-8') && strlen($cortado) === 79 && json_encode($cortado) !== false);
comprobar('Archivos::limpiarTexto cambia los bytes inválidos en vez de dejarlos pasar', mb_check_encoding(Archivos::limpiarTexto("ok\xFF", 64), 'UTF-8'));
file_put_contents($tmp . '/roto.json', '{no es json');
comprobar('Archivos::leerJson: sin archivo da [], con JSON roto lanza y nombra el archivo',
    Archivos::leerJson($tmp . '/no-hay.json', 'x') === [] && lanza(fn () => Archivos::leerJson($tmp . '/roto.json', 'cosas'), \RuntimeException::class));
@unlink($tmp . '/roto.json');
comprobar('Archivos::leerJsonExigido: sin archivo lanza con lo que faltaba; con JSON roto, JsonException',
    lanza(fn () => Archivos::leerJsonExigido($tmp . '/no-hay.json', 'las cosas'), \RuntimeException::class)
    && str_contains((function () use ($tmp) { try { Archivos::leerJsonExigido($tmp . '/no-hay.json', 'las cosas'); } catch (\RuntimeException $e) { return $e->getMessage(); } return ''; })(), 'No se puede leer las cosas')
    && lanza(fn () => Archivos::leerJsonExigido(__DIR__ . '/../../README.md', 'el texto'), \JsonException::class));
