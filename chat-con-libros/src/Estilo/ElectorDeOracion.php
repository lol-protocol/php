<?php
declare(strict_types=1);

namespace ChatLibros\Estilo;

use ChatLibros\Busqueda\Indice;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Texto\Idioma;

/**
 * De un pasaje, la oración que más responde a la pregunta, recortada si es muy larga. Parafraseador la presenta y,
 * si el libro lo permite, la moderniza.
 */
final class ElectorDeOracion
{
    /** Largo (en caracteres) desde el que una oración se recorta a su cláusula principal, y debajo del cual no se entiende sola. */
    private const ORACION_LARGA = 320;
    private const ORACION_CORTA = 90;

    /**
     * @param Indice|null $indice de él sale el peso de cada término de búsqueda (su idf en el libro); sin él, todos valen 1
     * @param float $castigoPregunta por cuánto se multiplica el puntaje de una oración que es una pregunta
     */
    public function __construct(
        private readonly Idioma $idioma,
        private readonly ?Indice $indice = null,
        private readonly float $castigoPregunta = 0.5,
    ) {
    }

    /** En chino y japonés una oración es mucho más corta en caracteres que en una lengua con espacios. */
    private function escala(): int
    {
        return $this->idioma->esCjk() ? 3 : 1;
    }

    /**
     * La oración del pasaje con más palabras de la pregunta (las raras pesan más; una oración que
     * es una pregunta, la mitad). Si es corta, o es una pregunta, se le suma la siguiente: sola no
     * se entiende, o no trae la respuesta.
     *
     * @param list<string> $terminos
     */
    public function elegir(string $pasaje, array $terminos): string
    {
        $oraciones = Ventanas::oraciones($pasaje);
        if ($oraciones === []) {
            return trim($pasaje);
        }
        $mejor = self::mejor(array_map(
            fn (string $o): float => $this->coincidencias($o, $terminos) * (self::esPregunta($o) ? $this->castigoPregunta : 1.0),
            $oraciones,
        ));
        $texto = $this->recortar($oraciones[$mejor], $terminos);
        if ((mb_strlen($texto) < intdiv(self::ORACION_CORTA, $this->escala()) || self::esPregunta($oraciones[$mejor])) && isset($oraciones[$mejor + 1])) {
            $texto .= $this->idioma->espacio() . $this->recortar($oraciones[$mejor + 1], $terminos);
        }
        return $texto;
    }

    /** @param non-empty-list<float> $puntajes; da el lugar del más alto (a igual puntaje, el primero) */
    private static function mejor(array $puntajes): int
    {
        return (int) array_search(max($puntajes), $puntajes, true);
    }

    private static function esPregunta(string $oracion): bool
    {
        return str_contains($oracion, '?') || str_contains($oracion, '？');
    }

    /** @param list<string> $terminos */
    private function coincidencias(string $texto, array $terminos): float
    {
        $p = 0.0;
        foreach (array_intersect(array_unique($this->idioma->terminos($texto)), $terminos) as $t) {
            $p += $this->indice?->peso($t) ?? 1.0;
        }
        return $p;
    }

    /**
     * Una oración larga se queda con su primera cláusula (separada por «;» o «:») y con la que más
     * coincide con la pregunta, marcando los cortes con «(…)».
     *
     * @param list<string> $terminos
     */
    private function recortar(string $oracion, array $terminos): string
    {
        if (mb_strlen($oracion) <= intdiv(self::ORACION_LARGA, $this->escala())) {
            return $oracion;
        }
        // «Juan 3:16» y «las 12:30» no se parten: tras «;» y «:» tiene que haber un espacio, que en chino y japonés no se escribe.
        $clausulas = preg_split('/(?<=[;:])\s+|(?<=[；：])\s*/u', $oracion, -1, PREG_SPLIT_NO_EMPTY) ?: [$oracion];
        if (count($clausulas) < 2) {
            return $oracion;
        }
        $mejor = self::mejor(array_map(fn (string $c): float => $this->coincidencias($c, $terminos), $clausulas));
        $partes = match ($mejor) {
            0 => [$clausulas[0]],
            1 => [$clausulas[0] . $this->idioma->espacio() . $clausulas[1]], // seguidas: no se corta nada entre las dos
            default => [$clausulas[0], '(…)', $clausulas[$mejor]],
        };
        // Con rtrim() se quitarían bytes, no signos, y una «ь» o una «会» del final quedaría partida.
        $texto = (string) preg_replace('/[;:,；：，\s]+$/Du', '', implode(' ', $partes));
        return $mejor < count($clausulas) - 1 ? "$texto (…)" : $texto;
    }
}
