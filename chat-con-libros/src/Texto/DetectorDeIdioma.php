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
        $analisis = self::analizar($texto);
        $codigos = self::porEscritura($analisis);
        if ($codigos !== null) {
            // Un texto de solo ideogramas es igual de chino que de japonés: gana el idioma preferido si es uno de los dos.
            return $preferido !== null && in_array($preferido->codigo, $codigos, true)
                ? $preferido
                : Idioma::cargar($codigos[0] ?? Idioma::GENERICO);
        }

        $puntajes = self::puntajesLatinos($analisis['muestra']);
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

    /** El idioma en que se le contesta a una pregunta: el suyo y, si no se distingue o empata, $porDefecto (el del libro). */
    public static function deLaPregunta(string $pregunta, Idioma $porDefecto): Idioma
    {
        $detectado = self::detectar($pregunta, $porDefecto);
        return $detectado->codigo === Idioma::GENERICO ? $porDefecto : $detectado;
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
        $analisis = self::analizar($texto);
        $codigos = self::porEscritura($analisis);
        if ($codigos !== null) {
            return array_map(Idioma::cargar(...), array_values(array_diff($codigos, [$libro->codigo])));
        }

        $puntajes = self::puntajesLatinos($analisis['muestra']);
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
     * Los idiomas que dice la escritura por sí sola, del más probable al menos; ninguno si el texto no tiene letras, y null si
     * está en alfabeto latino y hay que mirar las palabras.
     *
     * @param array{letras:int, kana:int, han:int, cirilico:int, muestra:string} $analisis
     * @return list<string>|null
     */
    private static function porEscritura(array $analisis): ?array
    {
        return match (true) {
            $analisis['letras'] === 0 => [],
            $analisis['kana'] * 20 >= $analisis['letras'] => ['ja'],
            $analisis['han'] * 5 >= $analisis['letras'] => ['zh', 'ja'],
            $analisis['cirilico'] * 5 >= $analisis['letras'] * 2 => ['ru'],
            default => null,
        };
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
     * De cada idioma de alfabeto latino, cuántas de las primeras palabras del texto son palabras vacías suyas.
     *
     * @return array{aciertos:array<string,int>, terminos:int}
     */
    private static function puntajesLatinos(string $muestra): array
    {
        preg_match_all(Idioma::PALABRA, Idioma::generico()->normalizar($muestra), $m);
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
