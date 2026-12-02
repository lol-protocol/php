<?php
declare(strict_types=1);

namespace ChatLibros;

/**
 * La tabla de datos/plegado.tsv: cada letra con su forma sin marcas (é → e, ñ → n, ß → ss, ё → е).
 * La leen PHP y Java, así que los dos pliegan igual y ninguno depende de la extensión intl.
 */
final class Plegado
{
    /** @var array<string,string>|null */
    private static ?array $tabla = null;

    /** @return array<string,string> */
    public static function tabla(): array
    {
        if (self::$tabla === null) {
            self::$tabla = [];
            $ruta = dirname(__DIR__) . '/datos/plegado.tsv';
            foreach (file($ruta, FILE_IGNORE_NEW_LINES) ?: [] as $linea) {
                if ($linea === '' || $linea[0] === '#') {
                    continue;
                }
                [$letra, $reemplazo] = explode("\t", $linea, 2);
                self::$tabla[$letra] = $reemplazo;
            }
        }
        return self::$tabla;
    }

    /** Minúsculas, sin marcas combinantes (U+0300–U+036F) y con cada letra de la tabla plegada. */
    public static function plegar(string $texto): string
    {
        $minusculas = mb_strtolower($texto, 'UTF-8');
        $sinMarcas = (string) preg_replace('/[\x{0300}-\x{036F}]/u', '', $minusculas);
        return strtr($sinMarcas, self::tabla());
    }
}
