<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/**
 * Medida con la tabla de anchos de una fuente (ver datos/tablas/anchos.json) y su kerning (ver datos/tablas/kerning.json.gz): el
 * ajuste de los pares de letras (latinas, griegas y cirílicas) dentro de una palabra, que casi siempre acorta la línea.
 * Lo que no está en la tabla (otras escrituras) no se ajusta, así que ahí la medida sale igual o algo mayor que la real.
 */
final class MedidorConFuente implements MedidorDeTexto
{
    use LetrasSinFuente;

    /** Cuántas palabras medidas se recuerdan: de sobra para un libro, sin que una lista larga acumule memoria. */
    private const PALABRAS_RECORDADAS = 20_000;

    /** @var array<string, int> lo que mide cada palabra ya medida, en milésimas de em */
    private array $palabras = [];

    /**
     * @param array<int, int> $anchos código Unicode => ancho en milésimas de em
     * @param array<int, int> $extras lo mismo, para las letras que la fuente no tiene pero sí las fuentes extra (ver Fuentes::usarExtras)
     * @param array<string, int> $formas palabra compuesta de antemano (árabe, devanagari…) => su ancho en milésimas de em
     */
    public function __construct(
        private readonly array $anchos,
        /** Ancho que se da a una letra que ni la fuente ni las extra tienen: la media de las minúsculas. */
        private readonly int $promedio,
        private readonly int $unidades,
        private readonly array $extras = [],
        private readonly array $formas = [],
        /** @var array<string, string> letra que va antes en un par => la letra base con la que se ajusta igual («á» => «a») */
        private readonly array $primero = [],
        /** @var array<string, string> lo mismo, para la letra que va después */
        private readonly array $segundo = [],
        /** @var array<string, int> ajuste de cada par de letras («AV»), en milésimas de em */
        private readonly array $pares = [],
    ) {
    }

    public function em(string $texto): float
    {
        if ($this->formas === []) {
            return $this->sumar($texto) / $this->unidades;
        }

        // Una palabra compuesta de antemano mide lo que mide compuesta, no la suma de sus letras sueltas.
        $suma = 0;
        foreach (Fuentes::trozos($texto, $this->formas) as $trozo) {
            $suma += $this->formas[$trozo] ?? $this->sumar($trozo);
        }

        return $suma / $this->unidades;
    }

    /**
     * Lo que mide un texto sin palabras compuestas. El kerning solo ajusta letras de una misma palabra (ningún par lleva
     * espacio), así que es la suma de sus palabras más sus espacios. Al envolver un texto se mide la misma palabra
     * cientos de veces: cada una se suma letra por letra una sola vez.
     */
    private function sumar(string $texto): int
    {
        $palabras = explode(' ', $texto);
        $suma = (count($palabras) - 1) * $this->anchoDe(0x20);
        foreach ($palabras as $palabra) {
            if (!isset($this->palabras[$palabra])) {
                if (count($this->palabras) >= self::PALABRAS_RECORDADAS) {
                    $this->palabras = [];
                }
                $this->palabras[$palabra] = $this->sumarLetras($palabra);
            }
            $suma += $this->palabras[$palabra];
        }

        return $suma;
    }

    /** El ancho de una letra por su código Unicode, en milésimas de em y sin kerning. */
    private function anchoDe(int $codigo): int
    {
        return $this->anchos[$codigo] ?? $this->extras[$codigo] ?? $this->promedio;
    }

    private function sumarLetras(string $texto): int
    {
        $suma = 0;
        $anterior = '';
        foreach (mb_str_split($texto) as $letra) {
            $codigo = mb_ord($letra);
            if ($codigo < 0x20) {
                $anterior = '';
                continue;
            }
            $suma += $this->anchoDe($codigo) + $this->ajuste($anterior, $letra);
            $anterior = $letra;
        }

        return $suma;
    }

    /** Lo que se acerca (negativo) o se separa la letra `$b` de la `$a` que la precede, en milésimas de em. */
    public function ajuste(string $a, string $b): int
    {
        return $a === '' || $this->pares === [] ? 0 : $this->pares[($this->primero[$a] ?? $a) . ($this->segundo[$b] ?? $b)] ?? 0;
    }
}
