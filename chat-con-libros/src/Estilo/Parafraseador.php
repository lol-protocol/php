<?php
declare(strict_types=1);

namespace ChatLibros\Estilo;

use ChatLibros\Libros\Ventanas;
use ChatLibros\Texto\Idioma;

/**
 * Dice con otras palabras —las del propio libro— el pasaje que responde, solo con reglas: no inventa nada. Funciona
 * con cualquier libro largo, en cualquier idioma (los libros cortos se citan tal cual).
 *
 * Pasos: (1) elige la oración del pasaje que más tiene que ver con la pregunta (las palabras raras pesan más, una
 * pregunta vale la mitad) y recorta las muy largas a su cláusula principal; (2) la presenta con una frase según qué
 * se pregunta (por qué, quién, dónde: datos/estaticos/idiomas/<código>.tsv), en el idioma de la pregunta; (3) si el libro trae
 * una tabla de modernización (Modernizador), en el estilo «moderno» pone el texto en lenguaje actual y deja el original
 * debajo; en el «original» y en un libro sin tabla, lo muestra tal como está.
 *
 * Garantía (comprobar): cada palabra de la respuesta sale del pasaje, de la modernización o de la frase de
 * presentación. Si no, se descarta la paráfrasis y se devuelve la cita tal cual. Solo PHP.
 */
final class Parafraseador
{
    /** Con tabla de modernización: el texto en lenguaje actual, con el original debajo. */
    public const MODERNO = 'moderno';

    /** Solo elige y presenta; el texto queda como lo escribió el autor. */
    public const ORIGINAL = 'original';

    /** Si es uno de los dos estilos; acepta cualquier tipo porque viene de un JSON o de la línea de comandos. */
    public static function esEstilo(mixed $estilo): bool
    {
        return in_array($estilo, [self::MODERNO, self::ORIGINAL], true);
    }

    /** Largo (en caracteres) desde el que una oración se recorta a su cláusula principal, y debajo del cual no se entiende sola. */
    private const ORACION_LARGA = 320;
    private const ORACION_CORTA = 90;

    /** @var array<string,true> palabras de las frases de presentación, que pueden salir sin estar en el pasaje */
    private array $permitidas = [];

    /**
     * @param Idioma $idioma el idioma del libro (sus comillas y su escritura)
     * @param array<string,float> $pesos peso de cada término de búsqueda (su idf en el libro); uno sin peso vale 1
     * @param float $castigoPregunta por cuánto se multiplica el puntaje de una oración que es una pregunta
     */
    public function __construct(
        private readonly Idioma $idioma,
        private readonly array $pesos = [],
        private readonly ?Modernizador $modernizador = null,
        private readonly float $castigoPregunta = 0.5,
    ) {
    }

    /** Si el libro tiene tabla de modernización, y por tanto dos estilos. */
    public function tieneEstilos(): bool
    {
        return $this->modernizador !== null;
    }

    /**
     * @param list<string> $terminos la pregunta ya normalizada (y con sus sinónimos), para elegir la oración
     * @param Idioma|null $deLaPregunta el idioma de la pregunta, en el que va la frase de presentación (el del libro si no se dice)
     * @return array{texto:string, parafraseado:bool}
     */
    public function responder(array $terminos, string $pregunta, string $capitulo, string $pasaje, string $estilo = self::MODERNO, ?Idioma $deLaPregunta = null): array
    {
        $i = $deLaPregunta ?? $this->idioma;
        $elegido = $this->elegir($pasaje, $terminos);
        $intro = $this->presentacion($pregunta, $capitulo, $i);
        $tal = "$intro " . $this->idioma->citar($elegido);

        if ($this->modernizador === null || $estilo === self::ORIGINAL) {
            return ['texto' => $tal, 'parafraseado' => false];
        }
        $nuevo = $this->modernizador->aplicar($elegido);
        if (!$this->comprobar("$intro $nuevo", "$pasaje $intro")) {
            return ['texto' => $tal, 'parafraseado' => false];
        }
        return [
            'texto' => "$intro $nuevo" . ($nuevo === $elegido ? '' : "\n   " . $i->mensaje('texto-original') . ' ' . $this->idioma->citar($elegido)),
            'parafraseado' => $nuevo !== $elegido,
        ];
    }

    /** En chino y japonés una oración es mucho más corta en caracteres que en una lengua con espacios. */
    private function escala(): int
    {
        return $this->idioma->escritura === 'cjk' ? 3 : 1;
    }

    // ---- (1) elegir -----------------------------------------------------------------------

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
        $mejor = 0;
        $mejorPuntaje = -1.0;
        foreach ($oraciones as $i => $o) {
            $p = $this->coincidencias($o, $terminos) * (self::esPregunta($o) ? $this->castigoPregunta : 1.0);
            if ($p > $mejorPuntaje) {
                [$mejor, $mejorPuntaje] = [$i, $p];
            }
        }
        $texto = $this->recortar($oraciones[$mejor], $terminos);
        if ((mb_strlen($texto) < intdiv(self::ORACION_CORTA, $this->escala()) || self::esPregunta($oraciones[$mejor])) && isset($oraciones[$mejor + 1])) {
            $texto .= ($this->idioma->escritura === 'cjk' ? '' : ' ') . $this->recortar($oraciones[$mejor + 1], $terminos);
        }
        return $texto;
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
            $p += $this->pesos[$t] ?? 1.0;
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
        $clausulas = preg_split('/(?<=[;:；：])\s*/u', $oracion, -1, PREG_SPLIT_NO_EMPTY) ?: [$oracion];
        if (count($clausulas) < 2) {
            return $oracion;
        }
        $mejor = 0;
        $mejorPuntaje = -1.0;
        foreach ($clausulas as $i => $c) {
            $p = $this->coincidencias($c, $terminos);
            if ($p > $mejorPuntaje) {
                [$mejor, $mejorPuntaje] = [$i, $p];
            }
        }
        $partes = $mejor === 0 ? [$clausulas[0]] : [$clausulas[0], '(…)', $clausulas[$mejor]];
        $texto = rtrim(implode(' ', $partes), ';:,；：， ');
        return $mejor < count($clausulas) - 1 ? "$texto (…)" : $texto;
    }

    // ---- (2) presentar --------------------------------------------------------------------

    /** «Según «Chapter 2»:», «La razón está en «Capítulo 3»:»…, según qué se pregunta, en el idioma $i. */
    public function presentacion(string $pregunta, string $capitulo, Idioma $i): string
    {
        $intro = $i->mensaje('presentacion.' . $i->tipoDePregunta($pregunta), ['donde' => $this->idioma->citar(self::etiqueta($capitulo))]);
        foreach (preg_split('/[^\p{L}\p{M}\p{N}]+/u', mb_strtolower($intro), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $w) {
            $this->permitidas[$w] = true;
        }
        return $intro;
    }

    /** «Parte I, cap. VIII: Del buen suceso…» → «Parte I, cap. VIII»: lo que hay antes de los dos puntos, si es corto. */
    private static function etiqueta(string $capitulo): string
    {
        if (preg_match('/^(.{1,40}?)\s*[:：]/u', $capitulo, $m) === 1) {
            return $m[1];
        }
        return mb_strlen($capitulo) > 60 ? mb_substr($capitulo, 0, 57) . '…' : $capitulo;
    }

    // ---- garantía -------------------------------------------------------------------------

    /** Cada palabra del resultado tiene que estar en el origen o venir de la modernización o de la presentación. */
    public function comprobar(string $resultado, string $origen): bool
    {
        if (!mb_check_encoding($resultado, 'UTF-8')) {
            return false;
        }
        $base = array_fill_keys(self::palabrasDe($origen), true) + $this->permitidas + ($this->modernizador?->permitidas() ?? []);
        foreach (self::palabrasDe($resultado) as $w) {
            if (!isset($base[$w])) {
                return false;
            }
        }
        return true;
    }

    /** @return list<string> */
    private static function palabrasDe(string $s): array
    {
        preg_match_all('/\p{L}+/u', mb_strtolower($s), $m);
        return $m[0];
    }
}
