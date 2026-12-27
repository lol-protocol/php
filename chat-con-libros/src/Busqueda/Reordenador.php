<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

/**
 * Afina el orden que da BM25 en un libro largo: sube los pasajes que traen todas las ideas de la pregunta (cobertura) y los que
 * las traen juntas (proximidad). Java hace lo mismo (Reordenador.java).
 */
final class Reordenador
{
    public function __construct(private readonly Indice $indice)
    {
    }

    /**
     * Reordena resultados por cobertura: el puntaje de cada pasaje se multiplica por 1 + $peso × (la parte del idf de las
     * ideas de la consulta que el pasaje contiene, sea con la palabra o con un sinónimo). El coseno ya premia las palabras en común, pero no que estén todas.
     * Solo lo usa la búsqueda de libro largo (la versión en Java hace lo mismo, en el mismo orden).
     *
     * @param list<array{pasaje:int, puntaje:float}> $resultados
     * @param list<string|list<string>> $ideas ver Indice::buscarBm25
     * @return list<array{pasaje:int, puntaje:float}> del mejor al peor, con el puntaje ya ajustado
     */
    public function porCobertura(array $resultados, array $ideas, float $peso): array
    {
        $donde = array_values(array_filter(array_map($this->indice->posteoDeIdea(...), Indice::sinRepetir($ideas)), static fn (array $p): bool => $p !== []));
        $idf = array_map(fn (array $pasajes): float => Indice::idf($this->indice->pasajes(), count($pasajes)), $donde);
        $total = array_sum($idf);
        if ($total <= 0.0 || $peso <= 0.0) {
            return $resultados;
        }
        foreach ($resultados as $i => $resultado) {
            $dentro = 0.0;
            foreach ($idf as $n => $valor) {
                if (isset($donde[$n][$resultado['pasaje']])) {
                    $dentro += $valor;
                }
            }
            $resultados[$i]['puntaje'] = $resultado['puntaje'] * (1.0 + $peso * $dentro / $total);
        }
        return Indice::ordenados($resultados);
    }

    /**
     * Reordena por proximidad: multiplica el puntaje por 1 + peso × k / tramo, con k las ideas distintas de la consulta
     * que el pasaje tiene (al menos 2) y tramo la menor cantidad de términos seguidos del pasaje que los contiene a todos.
     * Vale 1 si están pegados y baja si están lejos. Solo lo usa la búsqueda de libro largo (la versión en Java hace lo mismo).
     *
     * @param list<array{pasaje:int, puntaje:float}> $resultados
     * @param list<string|list<string>> $ideas ver Indice::buscarBm25
     * @return list<array{pasaje:int, puntaje:float}>
     */
    public function porProximidad(array $resultados, array $ideas, float $peso): array
    {
        if ($peso <= 0.0) {
            return $resultados;
        }
        $buscados = []; // término → su idea
        foreach ($ideas as $n => $idea) {
            foreach ((array) $idea as $t) {
                $buscados[$t] ??= $n;
            }
        }
        foreach ($resultados as $i => $resultado) {
            $puestos = [];
            foreach ($this->indice->datos()->terminosDe($resultado['pasaje']) as $puesto => $t) {
                if (isset($buscados[$t])) {
                    $puestos[] = [$puesto, $buscados[$t]];
                }
            }
            $k = count(array_unique(array_column($puestos, 1)));
            if ($k < 2) {
                continue;
            }
            $resultados[$i]['puntaje'] = $resultado['puntaje'] * (1.0 + $peso * $k / self::tramoMinimo($puestos, $k));
        }
        return Indice::ordenados($resultados);
    }

    /**
     * La menor cantidad de términos seguidos que contiene las $k ideas distintas de $puestos: una ventana que crece por
     * la derecha y, mientras las tenga todas, se achica por la izquierda.
     *
     * @param list<array{0:int, 1:int}> $puestos la posición y la idea de cada aparición, en orden
     */
    private static function tramoMinimo(array $puestos, int $k): int
    {
        $cuenta = [];
        $distintas = 0;
        $minimo = PHP_INT_MAX;
        $izquierda = 0;
        foreach ($puestos as [$posicion, $idea]) {
            $cuenta[$idea] = ($cuenta[$idea] ?? 0) + 1;
            if ($cuenta[$idea] === 1) {
                $distintas++;
            }
            while ($distintas === $k) {
                [$desde, $sale] = $puestos[$izquierda++];
                $minimo = min($minimo, $posicion - $desde + 1);
                if (--$cuenta[$sale] === 0) {
                    $distintas--;
                }
            }
        }
        return $minimo;
    }
}
