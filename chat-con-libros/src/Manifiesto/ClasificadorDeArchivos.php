<?php
declare(strict_types=1);

namespace ChatLibros\Manifiesto;

use ChatLibros\Rutas;

/** Qué es cada archivo: su tipo, su lenguaje, su emoji y si una línea es comentario. */
final class ClasificadorDeArchivos
{
    /** La extensión de un archivo, en minúsculas y sin punto. */
    public static function extensionDe(string $ruta): string
    {
        return strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
    }

    /** Si una extensión es de las que se miden como código. */
    public static function esCodigo(string $ext): bool
    {
        return in_array($ext, ['php', 'java', 'js'], true);
    }

    public static function tipoDe(string $ruta): string
    {
        $ext = self::extensionDe($ruta);
        return match (true) {
            str_starts_with($ruta, '_Garbage/') && $ext !== 'php' => 'archivo',
            str_starts_with($ruta, 'pruebas/') && $ext === 'php',
            str_starts_with($ruta, 'java/pruebas/') => 'prueba',
            str_starts_with($ruta, Rutas::EJEMPLOS . '/') => 'ejemplo',
            str_starts_with($ruta, 'docs/'), $ext === 'mmd' => 'diagrama',
            str_starts_with($ruta, 'web/') => 'web',
            $ext === 'md' => 'documento',
            in_array($ext, ['tsv', 'json', 'txt'], true) => 'dato',
            self::esCodigo($ext) => 'codigo',
            default => 'configuracion',
        };
    }

    public static function lenguajeDe(string $ruta): string
    {
        return match (self::extensionDe($ruta)) {
            'php' => 'PHP', 'java' => 'Java', 'js' => 'JavaScript', 'html' => 'HTML', 'css' => 'CSS', 'mmd' => 'Mermaid',
            'tsv' => 'TSV', 'json' => 'JSON', 'txt' => 'texto', 'md' => 'Markdown', default => 'texto',
        };
    }

    public static function emojiDe(string $ruta, string $tipo): string
    {
        return match (true) {
            $tipo === 'prueba' => '🧪',
            $tipo === 'ejemplo' => '📖',
            $tipo === 'diagrama' => '🧭',
            $tipo === 'web' => '🌐',
            $tipo === 'documento' => '📝',
            $tipo === 'dato' => '🗂️',
            $tipo === 'configuracion' => '⚙️',
            $tipo === 'archivo' => '🚧',
            str_ends_with($ruta, '.java') => '☕',
            str_starts_with($ruta, 'bin/') => '🛠️',
            default => '🐘',
        };
    }

    /** Cuántas líneas son solo comentario, según el lenguaje. */
    public static function esComentario(string $linea, string $ext): bool
    {
        $t = ltrim($linea);
        return match ($ext) {
            'php', 'java', 'js', 'css' => $t !== '' && ($t[0] === '*' || str_starts_with($t, '//') || str_starts_with($t, '/*')
                || ($ext === 'php' && $t[0] === '#' && !str_starts_with($t, '#['))),
            'mmd' => str_starts_with($t, '%%'),
            'html' => str_starts_with($t, '<!--'),
            'tsv', 'gitignore' => str_starts_with($t, '#'),
            default => false,
        };
    }
}
