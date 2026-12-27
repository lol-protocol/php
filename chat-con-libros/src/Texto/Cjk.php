<?php

declare(strict_types=1);

namespace ChatLibros\Texto;

/**
 * Chino y japonés: no hay espacios entre palabras, así que cada carácter y cada par de caracteres seguidos
 * es un término de búsqueda. Aquí está lo que decide qué es un carácter «cjk» y cómo se parte el texto.
 */
final class Cjk
{
    /** Si el carácter es del tipo que se indexa por caracteres: ideogramas Han (también «々», «〆» y «〇»: 佐々木, 二〇年), hiragana y katakana. */
    public static function esCjk(int $cp): bool
    {
        return ($cp >= 0x3005 && $cp <= 0x3007) || ($cp >= 0x3400 && $cp <= 0x4DBF) || ($cp >= 0x4E00 && $cp <= 0x9FFF) || ($cp >= 0xF900 && $cp <= 0xFAFF)
            || ($cp >= 0x20000 && $cp <= 0x3FFFF) || ($cp >= 0x3040 && $cp <= 0x30FF) || ($cp >= 0x31F0 && $cp <= 0x31FF);
    }

    public static function esHiragana(int $cp): bool
    {
        return $cp >= 0x3040 && $cp <= 0x309F;
    }

    /**
     * Parte una corrida de letras en trozos que son todos CJK o todos de otra escritura.
     *
     * @return list<array{bool,string}>
     */
    public static function partirPorEscritura(string $corrida): array
    {
        $trozos = [];
        $actual = '';
        $tipo = null;
        foreach (mb_str_split($corrida) as $c) {
            $esCjk = self::esCjk(mb_ord($c));
            if ($tipo !== null && $esCjk !== $tipo) {
                $trozos[] = [$tipo, $actual];
                $actual = '';
            }
            $tipo = $esCjk;
            $actual .= $c;
        }
        if ($tipo !== null) {
            $trozos[] = [$tipo, $actual];
        }
        return $trozos;
    }

    /**
     * De unos términos en chino o japonés, solo los pares: los caracteres sueltos se cuelan en todas partes. Si no hay ningún par, todos.
     *
     * @param list<string> $terminos
     * @return list<string>
     */
    public static function preferirPares(array $terminos): array
    {
        $pares = array_values(array_filter($terminos, static fn (string $termino): bool => mb_strlen($termino) >= 2));
        return $pares !== [] ? $pares : $terminos;
    }

    /**
     * Los caracteres para los que $corta da true cortan el texto; de cada trozo que
     * queda, por cada carácter: el carácter y, si hay otro detrás en el mismo trozo, el par.
     *
     * @return list<string>
     */
    public static function terminos(string $trozo, callable $corta): array
    {
        $terminos = [];
        /** @var list<string> $segmento */
        $segmento = [];
        $cerrar = function () use (&$segmento, &$terminos): void {
            $n = count($segmento);
            for ($i = 0; $i < $n; $i++) {
                $terminos[] = $segmento[$i];
                if ($i + 1 < $n) {
                    $terminos[] = $segmento[$i] . $segmento[$i + 1];
                }
            }
            $segmento = [];
        };
        foreach (mb_str_split($trozo) as $c) {
            if ($corta($c)) {
                $cerrar();
            } else {
                $segmento[] = $c;
            }
        }
        $cerrar();
        return $terminos;
    }
}
