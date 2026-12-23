<?php

declare(strict_types=1);

namespace ChatLibros\Texto;

/**
 * Qué idioma tiene un texto, por su escritura y, en alfabeto latino, por sus palabras vacías.
 * El idioma de un libro (o de una pregunta) se detecta aquí; Idioma solo sabe leer un perfil.
 */
final class DetectorDeIdioma
{
    /** Con cuántos términos se detecta el idioma de un texto, y qué parte de ellos tiene que ser palabras vacías. */
    private const TERMINOS_PARA_DETECTAR = 3000;
    private const MINIMO_VACIAS_POR_CIEN = 12;

    /** Desde cuántos idiomas se traduce una pregunta: los de alfabeto latino se parecen (es, pt, it empatan a menudo). */
    private const CANDIDATAS = 3;

    /**
     * El idioma en que está escrito un texto. Primero por la escritura (kana → japonés, ideogramas → chino, cirílico
     * → ruso) y, en alfabeto latino, por cuál de los idiomas tiene más palabras vacías entre las primeras palabras;
     * si ninguno llega al 12 %, es «und». Con $preferido (el idioma del libro, para detectar el de una pregunta), un
     * empate lo gana ese: «o que dizia a carta» es igual de español que de portugués.
     */
    public static function detectar(string $texto, ?Idioma $preferido = null): Idioma
    {
        $a = self::analizar($texto);
        if ($a['letras'] === 0) {
            return Idioma::generico();
        }
        $porEscritura = self::porEscritura($a);
        if ($porEscritura === 'zh' && $preferido !== null && $preferido->esCjk()) {
            return $preferido; // Un texto de solo ideogramas es igual de chino que de japonés: gana el preferido si es uno de los dos.
        }
        if ($porEscritura !== null) {
            return Idioma::cargar($porEscritura);
        }

        $puntajes = self::puntajesLatinos($a['muestra']);
        $mejor = null;
        $mejorAciertos = 0;
        foreach ($puntajes['aciertos'] as $codigo => $aciertos) {
            if ($aciertos > $mejorAciertos) {
                [$mejor, $mejorAciertos] = [Idioma::cargar($codigo), $aciertos];
            }
        }
        if ($preferido !== null && $mejorAciertos > 0 && ($puntajes['aciertos'][$preferido->codigo] ?? -1) === $mejorAciertos) {
            $mejor = $preferido;
        }
        if ($mejor === null || $puntajes['terminos'] === 0 || $mejorAciertos * 100 < $puntajes['terminos'] * self::MINIMO_VACIAS_POR_CIEN) {
            return Idioma::generico();
        }
        return $mejor;
    }

    /**
     * Los idiomas, distintos del del libro, en que podría estar escrita una pregunta, para traducirla con el diccionario
     * de equivalencias desde cada uno: no solo el más probable, porque una pregunta corta se confunde con un idioma
     * parecido (el portugués con el español) y, si solo tiene ideogramas, es igual de china que de japonesa. En
     * alfabeto latino, los que tienen al menos tantas palabras vacías como el del libro (y el 12 % del texto), los
     * tres mejores. Vacía si la pregunta parece estar en el idioma del libro.
     *
     * @return list<Idioma>
     */
    public static function candidatas(string $texto, Idioma $libro): array
    {
        $a = self::analizar($texto);
        if ($a['letras'] === 0) {
            return [];
        }
        $porEscritura = self::porEscritura($a);
        if ($porEscritura !== null) {
            $posibles = array_diff($porEscritura === 'zh' ? ['zh', 'ja'] : [$porEscritura], [$libro->codigo]);
            return array_values(array_map([Idioma::class, 'cargar'], $posibles));
        }

        $puntajes = self::puntajesLatinos($a['muestra']);
        $delLibro = $puntajes['aciertos'][$libro->codigo] ?? 0;
        $candidatas = [];
        foreach ($puntajes['aciertos'] as $codigo => $aciertos) {
            if ($codigo !== $libro->codigo && $aciertos > 0 && $aciertos >= $delLibro
                && $aciertos * 100 >= $puntajes['terminos'] * self::MINIMO_VACIAS_POR_CIEN) {
                $candidatas[$codigo] = $aciertos;
            }
        }
        arsort($candidatas); // estable: a igual puntaje, el orden de CODIGOS
        return array_map([Idioma::class, 'cargar'], array_slice(array_keys($candidatas), 0, self::CANDIDATAS));
    }

    /**
     * Cuántas letras de cada escritura tiene el principio de un texto.
     *
     * @return array{letras:int, kana:int, han:int, cirilico:int, muestra:string}
     */
    private static function analizar(string $texto): array
    {
        $muestra = mb_substr($texto, 0, 30000);
        $letras = $kana = $han = $cirilico = 0;
        foreach (mb_str_split($muestra) as $c) {
            if (preg_match('/^\p{L}$/u', $c) !== 1) {
                continue;
            }
            $letras++;
            $cp = mb_ord($c);
            if ($cp >= 0x3040 && $cp <= 0x30FF) {
                $kana++;
            } elseif (Cjk::esCjk($cp)) {
                $han++;
            } elseif ($cp >= 0x0400 && $cp <= 0x052F) {
                $cirilico++;
            }
        }
        return ['letras' => $letras, 'kana' => $kana, 'han' => $han, 'cirilico' => $cirilico, 'muestra' => $muestra];
    }

    /**
     * El idioma que delata la escritura (ja, zh o ru), o null si es alfabeto latino u otro. Solo ideogramas: zh, aunque puede ser ja.
     *
     * @param array{letras:int, kana:int, han:int, cirilico:int, muestra:string} $a
     */
    private static function porEscritura(array $a): ?string
    {
        return match (true) {
            $a['kana'] * 20 >= $a['letras'] => 'ja',
            $a['han'] * 5 >= $a['letras'] => 'zh',
            $a['cirilico'] * 5 >= $a['letras'] * 2 => 'ru',
            default => null,
        };
    }

    /**
     * De cada idioma de alfabeto latino, cuántas de las primeras palabras del texto son palabras vacías suyas.
     *
     * @return array{aciertos:array<string,int>, terminos:int}
     */
    private static function puntajesLatinos(string $muestra): array
    {
        preg_match_all('/[\p{L}\p{M}\p{N}]+/u', Idioma::generico()->normalizar($muestra), $m);
        $terminos = array_slice($m[0], 0, self::TERMINOS_PARA_DETECTAR);
        $aciertos = [];
        foreach (Idioma::todos() as $idioma) {
            if ($idioma->escritura !== 'latina') {
                continue;
            }
            $n = 0;
            foreach ($terminos as $t) {
                $n += $idioma->esVacia($t) ? 1 : 0;
            }
            $aciertos[$idioma->codigo] = $n;
        }
        return ['aciertos' => $aciertos, 'terminos' => count($terminos)];
    }
}
