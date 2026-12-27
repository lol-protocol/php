<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/** Lo que se repetía en cada lector de archivos de texto de datos/: partir en líneas y saltar las vacías y los comentarios. */
final class Lineas
{
    /** Ideogramas, kana y signos de ancho completo: entre ellos no va espacio. */
    private const ANCHOS = '\x{3000}-\x{30FF}\x{3400}-\x{9FFF}\x{F900}-\x{FAFF}\x{FF00}-\x{FF9F}\x{20000}-\x{3FFFF}';

    /** Un salto de línea en medio de un texto en chino o japonés, que al juntar las líneas no deja un espacio. */
    public const SALTO_ENTRE_ANCHOS = '/(?<=[' . self::ANCHOS . '])[ \t]*[\r\n]\s*(?=[' . self::ANCHOS . '])/u';

    /** @return list<string> las líneas de un texto, con cualquier salto de línea (\r\n, \n o \r) */
    public static function de(string $texto): array
    {
        return preg_split('/\r\n|\n|\r/', $texto) ?: [];
    }

    /**
     * El texto sin los espacios de los lados, también los que trim() no conoce: el espacio ancho «　» con que se sangra
     * en chino y japonés, el que no se parte y los demás de Unicode. Java: Lineas.recortar.
     */
    public static function recortar(string $texto): string
    {
        // Casi todos los textos empiezan y terminan en una letra o un signo ASCII: no hay nada que quitar ni que recorrer.
        if ($texto === '' || (self::esAsciiVisible($texto[0]) && self::esAsciiVisible($texto[-1]))) {
            return $texto;
        }
        return preg_replace('/^[\p{Z}\p{Cc}]+|[\p{Z}\p{Cc}]+$/Du', '', $texto) ?? trim($texto);
    }

    /**
     * Signos que no se ven y parten las palabras al buscarlas: el guion opcional («ca-mino», que solo sale al final de una línea), el
     * espacio de ancho cero y la marca de inicio de un archivo pegado a otro. El de U+2060 con «#» detrás lo pone DocumentoATexto.
     */
    public const INVISIBLES = '/[\x{00AD}\x{200B}\x{FEFF}]|\x{2060}(?!#)/u';

    /** El texto sin esos signos. Java: Lineas.sinInvisibles. */
    public static function sinInvisibles(string $texto): string
    {
        return preg_replace(self::INVISIBLES, '', $texto) ?? $texto;
    }

    /** El texto sin la coma, el punto y coma o los dos puntos en que quedó al cortarlo (rtrim quitaría bytes, y una «ь» quedaría partida). */
    public static function sinPausaFinal(string $texto): string
    {
        return preg_replace('/[;:,；：，、\p{Z}\p{Cc}]+$/Du', '', $texto) ?? $texto;
    }

    /**
     * Si un texto es solo un adorno que separa escenas («* * *», «# # #», «———», «◆»): no es un título ni algo que citar.
     * Java: Lineas.esAdorno.
     */
    public static function esAdorno(string $texto): bool
    {
        return preg_match('/^[\p{Z}\t\x{2060}*＊#=＝_~•·⁂※❦❧✻✽◆◇■□●○★☆×\-–—―─━]+$/Du', $texto) === 1;
    }

    private static function esAsciiVisible(string $byte): bool
    {
        return $byte > ' ' && $byte < "\x7F";
    }

    /**
     * Varios trozos de un texto en uno: con un espacio entre ellos, salvo si a los dos lados hay chino o japonés (sin contar
     * las comillas, los puntos suspensivos y la raya, que comparten con otras lenguas). Java: Lineas.unir.
     *
     * @param list<string> $trozos
     */
    public static function unir(array $trozos): string
    {
        $unido = '';
        $anterior = null;
        foreach ($trozos as $trozo) {
            $juntos = $anterior !== null && preg_match('/[' . self::ANCHOS . '][”’…—]*$/Du', $anterior) === 1
                && preg_match('/^[“‘…—]*[' . self::ANCHOS . ']/u', $trozo) === 1;
            $unido .= ($anterior === null || $juntos ? '' : ' ') . $trozo;
            $anterior = $trozo;
        }
        return $unido;
    }

    /** @return list<string> las líneas que no están vacías ni empiezan con «#» (sin recortarlas) */
    public static function utiles(string $texto): array
    {
        return array_values(array_filter(
            self::de($texto),
            static fn (string $l): bool => ($t = self::recortar($l)) !== '' && $t[0] !== '#',
        ));
    }

    /**
     * Las filas de un texto de datos separado por tabuladores: cada línea útil, partida en campos.
     *
     * @param int $campos cuántos campos como máximo (el último se queda con el resto de la línea); sin tope por defecto
     * @return list<list<string>>
     */
    public static function filas(string $texto, int $campos = PHP_INT_MAX): array
    {
        return array_map(static fn (string $l): array => explode("\t", $l, $campos), self::utiles($texto));
    }

    /** @return list<string> las líneas útiles de un archivo (ninguna si no se puede leer) */
    public static function delArchivo(string $ruta): array
    {
        return self::utiles(Normalizador::leer($ruta) ?? '');
    }

    /** @return list<list<string>> las filas de un archivo de datos con tabuladores (ninguna si no se puede leer) */
    public static function filasDelArchivo(string $ruta, int $campos = PHP_INT_MAX): array
    {
        return self::filas(Normalizador::leer($ruta) ?? '', $campos);
    }

    /** @return list<string> las opciones de un valor de un perfil, separadas por «|» (ninguna si está vacío) */
    public static function opciones(string $valor): array
    {
        return $valor === '' ? [] : explode('|', $valor);
    }
}
