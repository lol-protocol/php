<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

use ChatLibros\Libros\Libro;

/**
 * Busca en los índices los pasajes que se parecen a una pregunta: en un solo paso, o en dos para un libro largo.
 *
 * @phpstan-import-type Pasaje from Libro
 * @phpstan-import-type Cita from \ChatLibros\Chat\Conversador
 */
final class BuscadorDePasajes
{
    /**
     * En la búsqueda de libro largo, cuánto pesa que el pasaje traiga todas las palabras de la pregunta (ver
     * Indice::reordenarPorCobertura). Con 4 el capítulo a la primera pasó de 59 % a 75 % en las preguntas generadas con ruido;
     * con 8 y 16, a 77 % y 78 %: se deja en 4 porque con las preguntas escritas a mano no se nota y no conviene pasarse.
     */
    private const PESO_COBERTURA = 4.0;

    /** Cuántos de los mejores resultados se reordenan por cobertura (con 15, 30 o 60 el resultado fue el mismo). */
    private const CANDIDATOS = 30;

    /**
     * Peso de la proximidad (ver Indice::reordenarPorProximidad): con 1 a 6 el resultado fue parecido, con 3 el mejor, y con 12 ya
     * empeora. En chino y japonés no se usa: los bigramas se solapan y la ventana no mide cercanía.
     */
    public const PESO_PROXIMIDAD = 3.0;

    /**
     * @param list<Pasaje> $unidades lo que se busca: párrafos o ventanas de oraciones
     * @param Indice|null $indiceTexto solo en la búsqueda en dos pasos: el texto de los pasajes, sin el título
     * @param float $umbral puntaje coseno mínimo para citar un pasaje
     * @param int $pasajesParaCapitulo en dos pasos: cuántos de los mejores votan por su capítulo
     * @param float $pesoProximidad en dos pasos: cuánto premia que las palabras de la pregunta estén juntas; 0 = no
     * @param bool $bm25 el orden sale de BM25 (Indice::buscarBm25) y no del coseno, que solo decide el umbral
     */
    public function __construct(
        private readonly Indice $indice,
        private readonly ?Indice $indiceTexto,
        private readonly array $unidades,
        private readonly float $umbral,
        private readonly int $pasajesParaCapitulo,
        private readonly float $pesoProximidad = 0.0,
        private readonly bool $bm25 = false,
    ) {
    }

    /**
     * Los pasajes que más se parecen a los términos, del más parecido al menos, y solo los que pasan el umbral.
     *
     * @param list<string> $terminos
     * @return list<Cita>
     */
    public function buscar(array $terminos, int $max): array
    {
        if ($this->indiceTexto !== null) {
            return $this->enDosPasos($this->indiceTexto, $terminos, $max);
        }
        if ($this->bm25) {
            return $this->porBm25($terminos, $max);
        }
        $pasajes = [];
        foreach ($this->indice->buscar($terminos, $max) as $r) {
            if ($r['puntaje'] < $this->umbral) {
                continue;
            }
            $pasajes[] = $this->resultado($r['pasaje'], $r['puntaje']);
        }
        return $pasajes;
    }

    /**
     * Búsqueda por párrafos con BM25: se ordena por BM25 y cada pasaje tiene que pasar el umbral con su coseno (el que se
     * cita es el coseno, que sí está acotado: BM25 solo ordena).
     *
     * @param list<string> $terminos
     * @return list<Cita>
     */
    private function porBm25(array $terminos, int $max): array
    {
        $coseno = $this->indice->cosenos($terminos);
        $pasajes = [];
        foreach ($this->indice->buscarBm25($terminos, count($this->unidades)) as $r) {
            if (count($pasajes) >= $max) {
                break;
            }
            if (($coseno[$r['pasaje']] ?? 0.0) >= $this->umbral) {
                $pasajes[] = $this->resultado($r['pasaje'], $coseno[$r['pasaje']]);
            }
        }
        return $pasajes;
    }

    /**
     * Búsqueda en dos pasos para un libro largo: (1) los capítulos de los mejores pasajes, con el título sumado; (2) en cada
     * uno de los $max primeros, el pasaje que más se parece a la pregunta por su texto solo. Los títulos de capítulo suelen
     * resumirlo, así que sirven para elegirlo, pero no para elegir una frase dentro de él.
     *
     * @param list<string> $terminos
     * @return list<Cita>
     */
    private function enDosPasos(Indice $indiceTexto, array $terminos, int $max): array
    {
        // El umbral para callar mira el coseno puro, antes de reordenar.
        $cosenos = $this->indice->cosenos($terminos);
        if ($cosenos === [] || max($cosenos) < $this->umbral) {
            return [];
        }
        $candidatos = $this->candidatos($this->indice, $terminos, max($this->pasajesParaCapitulo, self::CANDIDATOS));
        $mejores = array_slice($this->reordenar($this->indice, $candidatos, $terminos), 0, $this->pasajesParaCapitulo);

        $porTexto = $this->candidatos($indiceTexto, $terminos, count($this->unidades));
        $corte = self::CANDIDATOS * 3;
        $porTexto = array_merge(
            $this->reordenar($indiceTexto, array_slice($porTexto, 0, $corte), $terminos),
            array_slice($porTexto, $corte),
        );
        $pasajes = [];
        foreach (array_slice($this->capitulosDe($mejores), 0, max(0, $max), true) as $capitulo => $puntaje) {
            // Ninguna palabra de la pregunta puede estar en el texto del capítulo y sí en su título: se cae a los mejores.
            $elegido = $this->primeroDelCapitulo($porTexto, (string) $capitulo, true) ?? $this->primeroDelCapitulo($mejores, (string) $capitulo, false);
            if ($elegido !== null) {
                $pasajes[] = $this->resultado($elegido, $puntaje);
            }
        }
        return $pasajes;
    }

    /**
     * Los $k pasajes que más se parecen a los términos en un índice, por BM25 o por coseno.
     *
     * @param list<string> $terminos
     * @return list<array{pasaje:int, puntaje:float}>
     */
    private function candidatos(Indice $indice, array $terminos, int $k): array
    {
        return $this->bm25 ? $indice->buscarBm25($terminos, $k) : $indice->buscar($terminos, $k);
    }

    /**
     * Los candidatos reordenados por cobertura y después por proximidad.
     *
     * @param list<array{pasaje:int, puntaje:float}> $candidatos
     * @param list<string> $terminos
     * @return list<array{pasaje:int, puntaje:float}>
     */
    private function reordenar(Indice $indice, array $candidatos, array $terminos): array
    {
        $porCobertura = $indice->reordenarPorCobertura($candidatos, $terminos, self::PESO_COBERTURA);
        return $indice->reordenarPorProximidad($porCobertura, $terminos, $this->pesoProximidad);
    }

    /**
     * Los capítulos de unos pasajes, del mejor al peor, cada uno con el puntaje de su mejor pasaje (sumarlos favorecía al
     * capítulo con muchos pasajes mediocres sobre el del único pasaje bueno).
     *
     * @param list<array{pasaje:int, puntaje:float}> $mejores
     * @return array<string,float>
     */
    private function capitulosDe(array $mejores): array
    {
        $porCapitulo = [];
        foreach ($mejores as $r) {
            $capitulo = $this->unidades[$r['pasaje']]['capitulo'];
            $porCapitulo[$capitulo] = max($porCapitulo[$capitulo] ?? 0.0, $r['puntaje']);
        }
        arsort($porCapitulo);
        return $porCapitulo;
    }

    /**
     * El primero de los resultados (ya ordenados) que es del capítulo dado.
     *
     * @param list<array{pasaje:int, puntaje:float}> $resultados
     * @param bool $conPuntaje si solo valen los que tienen alguna palabra en común con la pregunta
     */
    private function primeroDelCapitulo(array $resultados, string $capitulo, bool $conPuntaje): ?int
    {
        foreach ($resultados as $r) {
            if (($r['puntaje'] > 0.0 || !$conPuntaje) && $this->unidades[$r['pasaje']]['capitulo'] === $capitulo) {
                return $r['pasaje'];
            }
        }
        return null;
    }

    /** @return Cita la unidad de búsqueda $i con el puntaje dado */
    private function resultado(int $i, float $puntaje): array
    {
        return ['capitulo' => $this->unidades[$i]['capitulo'], 'texto' => $this->unidades[$i]['texto'], 'puntaje' => $puntaje];
    }
}
