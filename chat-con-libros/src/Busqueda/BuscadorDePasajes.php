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
     */
    public function __construct(
        private readonly Indice $indice,
        private readonly ?Indice $indiceTexto,
        private readonly array $unidades,
        private readonly float $umbral,
        private readonly int $pasajesParaCapitulo,
        /** @param float $pesoProximidad en dos pasos: cuánto premia que las palabras de la pregunta estén juntas; 0 = no */
        private readonly float $pesoProximidad = 0.0,
        /** @param bool $bm25 en dos pasos: los candidatos salen de BM25 (Indice::buscarBm25) y no del coseno */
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
            return $this->enDosPasos($terminos, $max);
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
        $coseno = [];
        foreach ($this->indice->buscar($terminos, count($this->unidades)) as $r) {
            $coseno[$r['pasaje']] = $r['puntaje'];
        }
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
     * Búsqueda en dos pasos para un libro largo: (1) los capítulos de los 5
     * mejores pasajes (con el título sumado), cada uno con el puntaje de su mejor pasaje (sumarlos favorecía al capítulo con
     * muchos pasajes mediocres sobre el del único pasaje bueno); (2) en cada uno de los $max primeros, el pasaje que
     * más se parece a la pregunta por su texto solo. Los títulos de capítulo suelen resumirlo,
     * así que sirven para elegirlo, pero no para elegir una frase dentro de él.
     *
     * @param list<string> $terminos
     * @return list<Cita>
     */
    private function enDosPasos(array $terminos, int $max): array
    {
        // Con BM25 los candidatos salen de buscarBm25 y del coseno solo se mira el mejor, para el umbral de abajo.
        $mejores = $this->indice->buscar($terminos, $this->bm25 ? 1 : max($this->pasajesParaCapitulo, self::CANDIDATOS));
        // El umbral para callar mira el coseno puro, antes de reordenar.
        if ($mejores === [] || $mejores[0]['puntaje'] < $this->umbral) {
            return [];
        }
        if ($this->bm25) {
            $mejores = $this->indice->buscarBm25($terminos, max($this->pasajesParaCapitulo, self::CANDIDATOS));
        }
        $mejores = $this->indice->reordenarPorCobertura($mejores, $terminos, self::PESO_COBERTURA);
        $mejores = array_slice($this->indice->reordenarPorProximidad($mejores, $terminos, $this->pesoProximidad), 0, $this->pasajesParaCapitulo);
        $porCapitulo = [];
        foreach ($mejores as $r) {
            $capitulo = $this->unidades[$r['pasaje']]['capitulo'];
            $porCapitulo[$capitulo] = max($porCapitulo[$capitulo] ?? 0.0, $r['puntaje']);
        }
        arsort($porCapitulo);

        $porTexto = $this->bm25
            ? ($this->indiceTexto?->buscarBm25($terminos, count($this->unidades)) ?? [])
            : ($this->indiceTexto?->buscar($terminos, count($this->unidades)) ?? []);
        if ($this->indiceTexto !== null) {
            $corte = self::CANDIDATOS * 3;
            $porTexto = array_merge(
                $this->indiceTexto->reordenarPorProximidad($this->indiceTexto->reordenarPorCobertura(array_slice($porTexto, 0, $corte), $terminos, self::PESO_COBERTURA), $terminos, $this->pesoProximidad),
                array_slice($porTexto, $corte),
            );
        }
        $pasajes = [];
        foreach (array_slice($porCapitulo, 0, max(0, $max), true) as $capitulo => $puntaje) {
            // Ninguna palabra de la pregunta puede estar en el texto del capítulo y sí en su título: se cae a los mejores.
            $elegido = $this->primeroDelCapitulo($porTexto, (string) $capitulo, true) ?? $this->primeroDelCapitulo($mejores, (string) $capitulo, false);
            if ($elegido !== null) {
                $pasajes[] = $this->resultado($elegido, $puntaje);
            }
        }
        return $pasajes;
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
