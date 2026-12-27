<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

use ChatLibros\Libros\Libro;

/**
 * Busca en los índices los pasajes que se parecen a una pregunta: en un solo paso, o en dos para un libro largo.
 * El orden sale de BM25 (Indice::buscarBm25); el coseno solo decide el umbral.
 *
 * @phpstan-import-type Pasaje from Libro
 * @phpstan-import-type Cita from \ChatLibros\Chat\Conversador
 */
final class BuscadorDePasajes
{
    /**
     * En la búsqueda de libro largo, cuánto pesa que el pasaje traiga todas las palabras de la pregunta (ver
     * Reordenador::porCobertura). Con más de 12 ya casi no sube; con menos, un pasaje que repite una palabra le gana al que
     * las trae todas. Las medidas, en docs/medicion.md («Una idea, un voto»).
     */
    public const PESO_COBERTURA = 12.0;

    /** El de chino y japonés: los pares de caracteres se solapan, cuentan varias veces lo mismo, y con 12 empeora un poco. */
    public const PESO_COBERTURA_CJK = 4.0;

    /** Cuántos de los mejores resultados se reordenan por cobertura (con 15, 30 o 60 el resultado fue el mismo). */
    private const CANDIDATOS = 30;

    /**
     * Peso de la proximidad (ver Reordenador::porProximidad): con 1 a 6 el resultado fue parecido, con 3 el mejor, y con 12 ya
     * empeora. En chino y japonés no se usa: los bigramas se solapan y la ventana no mide cercanía.
     */
    public const PESO_PROXIMIDAD = 3.0;

    /**
     * @param list<Pasaje> $unidades lo que se busca: párrafos o ventanas de oraciones
     * @param Indice|null $indiceTexto solo en la búsqueda en dos pasos: el texto de los pasajes, sin el título
     * @param float $umbral puntaje coseno mínimo para citar un pasaje
     * @param int $pasajesParaCapitulo en dos pasos: cuántos de los mejores votan por su capítulo
     * @param float $pesoProximidad en dos pasos: cuánto premia que las palabras de la pregunta estén juntas; 0 = no
     */
    public function __construct(
        private readonly Indice $indice,
        private readonly ?Indice $indiceTexto,
        private readonly array $unidades,
        private readonly float $umbral,
        private readonly int $pasajesParaCapitulo,
        private readonly float $pesoProximidad = 0.0,
        private readonly float $pesoCobertura = self::PESO_COBERTURA,
    ) {
    }

    /**
     * Los pasajes que más se parecen a la pregunta, del más parecido al menos, y solo los que pasan el umbral.
     *
     * @param list<string|list<string>> $ideas los términos de la pregunta; uno con sinónimos, como lista (ver Indice::buscarBm25)
     * @param list<string>|null $terminos los de la pregunta con sus repeticiones, para el coseno; sin decirlos, los de las ideas
     * @return list<Cita>
     */
    public function buscar(array $ideas, int $max, ?array $terminos = null): array
    {
        $terminos ??= self::terminosDe($ideas);
        return $this->indiceTexto !== null
            ? $this->enDosPasos($this->indiceTexto, $ideas, $terminos, $max)
            : $this->enUnPaso($ideas, $terminos, $max);
    }

    /**
     * Búsqueda por párrafos: se ordena por BM25 y cada pasaje tiene que pasar el umbral con su coseno (el que se
     * cita es el coseno, que sí está acotado: BM25 solo ordena).
     *
     * @param list<string|list<string>> $ideas
     * @param list<string> $terminos los de todas las ideas, para el coseno
     * @return list<Cita>
     */
    private function enUnPaso(array $ideas, array $terminos, int $max): array
    {
        $coseno = $this->indice->cosenos($terminos);
        $pasajes = [];
        foreach ($this->indice->buscarBm25($ideas, count($this->unidades)) as $resultado) {
            if (count($pasajes) >= $max) {
                break;
            }
            if (($coseno[$resultado['pasaje']] ?? 0.0) >= $this->umbral) {
                $pasajes[] = $this->resultado($resultado['pasaje'], $coseno[$resultado['pasaje']]);
            }
        }
        return $pasajes;
    }

    /**
     * Búsqueda en dos pasos para un libro largo: (1) los capítulos de los mejores pasajes, con el título sumado; (2) en cada
     * uno de los $max primeros, el pasaje que más se parece a la pregunta por su texto solo. Los títulos de capítulo suelen
     * resumirlo, así que sirven para elegirlo, pero no para elegir una frase dentro de él.
     *
     * @param list<string|list<string>> $ideas
     * @param list<string> $terminos los de todas las ideas, para el coseno
     * @return list<Cita>
     */
    private function enDosPasos(Indice $indiceTexto, array $ideas, array $terminos, int $max): array
    {
        // El umbral para callar mira el coseno puro, antes de reordenar.
        $cosenos = $this->indice->cosenos($terminos);
        if ($cosenos === [] || max($cosenos) < $this->umbral) {
            return [];
        }
        $candidatos = $this->indice->buscarBm25($ideas, max($this->pasajesParaCapitulo, self::CANDIDATOS));
        $mejores = array_slice($this->reordenar($this->indice, $candidatos, $ideas), 0, $this->pasajesParaCapitulo);

        $porTexto = $indiceTexto->buscarBm25($ideas, count($this->unidades));
        $corte = self::CANDIDATOS * 3;
        $porTexto = array_merge(
            $this->reordenar($indiceTexto, array_slice($porTexto, 0, $corte), $ideas),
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
     * Los candidatos reordenados por cobertura y después por proximidad.
     *
     * @param list<array{pasaje:int, puntaje:float}> $candidatos
     * @param list<string|list<string>> $ideas
     * @return list<array{pasaje:int, puntaje:float}>
     */
    private function reordenar(Indice $indice, array $candidatos, array $ideas): array
    {
        $reordenador = new Reordenador($indice);
        return $reordenador->porProximidad($reordenador->porCobertura($candidatos, $ideas, $this->pesoCobertura), $ideas, $this->pesoProximidad);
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
        foreach ($mejores as $resultado) {
            $capitulo = $this->unidades[$resultado['pasaje']]['capitulo'];
            $porCapitulo[$capitulo] = max($porCapitulo[$capitulo] ?? 0.0, $resultado['puntaje']);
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
        foreach ($resultados as $resultado) {
            if (($resultado['puntaje'] > 0.0 || !$conPuntaje) && $this->unidades[$resultado['pasaje']]['capitulo'] === $capitulo) {
                return $resultado['pasaje'];
            }
        }
        return null;
    }

    /** @return Cita la unidad de búsqueda $i con el puntaje dado */
    private function resultado(int $i, float $puntaje): array
    {
        return ['capitulo' => $this->unidades[$i]['capitulo'], 'texto' => $this->unidades[$i]['texto'], 'puntaje' => $puntaje];
    }

    /**
     * @param list<string|list<string>> $ideas
     * @return list<string> los términos de todas, seguidos
     */
    private static function terminosDe(array $ideas): array
    {
        return array_merge(...array_map(static fn (string|array $idea): array => (array) $idea, $ideas));
    }
}
