<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

use ChatLibros\Texto\Normalizador;

/**
 * Índice TF-IDF con similitud coseno sobre los pasajes de un libro.
 *
 * idf(t) = ln((N + 1) / (df(t) + 1)) + 1, y cada pasaje y cada consulta se normalizan a
 * longitud 1. Los empates se resuelven por el número de pasaje (el primero gana).
 * La versión en Java (java/src/chatlibros/Indice.java) suma en el mismo orden, para que
 * los puntajes coincidan con `pruebas/datos/vectores.tsv`.
 */
final class Indice
{
    /** @var array<string,float> */
    private array $idf = [];

    /** @var list<array<string,float>> */
    private array $vectores = [];

    /** @var list<list<string>> */
    private array $terminosDe = [];

    /** @var array<string,list<array{0:int,1:int}>>|null término → [pasaje, veces] de cada pasaje que lo tiene; se arma al primer uso de buscarBm25 */
    private ?array $posteo = null;

    /** Parámetros de BM25: saturación de la frecuencia del término y peso de la longitud del pasaje. */
    public const BM25_K1 = 1.2;
    public const BM25_B = 0.75;

    /**
     * @param list<list<string>> $pasajes términos normalizados de cada pasaje
     */
    public function __construct(array $pasajes)
    {
        $n = count($pasajes);
        $df = [];
        foreach ($pasajes as $terminos) {
            foreach (array_unique($terminos) as $t) {
                $df[$t] = ($df[$t] ?? 0) + 1;
            }
        }
        foreach ($df as $t => $d) {
            $this->idf[(string) $t] = log(($n + 1) / ($d + 1)) + 1.0;
        }
        foreach ($pasajes as $terminos) {
            $this->terminosDe[] = $terminos;
            $this->vectores[] = $this->vector($terminos);
        }
    }

    /**
     * El idf de cada término sobre los pasajes (para pesar las palabras raras al elegir una oración: ver Parafraseador).
     *
     * @return array<string,float>
     */
    public function pesos(): array
    {
        return $this->idf;
    }

    /**
     * La parte de las palabras de la consulta que el libro conoce, es decir, que aparecen en algún pasaje. Cada palabra
     * viene con sus equivalentes (sinónimos): basta con que el libro conozca uno. Una pregunta de la que el libro no
     * conoce casi nada no es sobre él, aunque un pasaje comparta una palabra suelta.
     *
     * @param list<list<string>> $palabras cada una, con los términos que la representan (ella misma y sus sinónimos)
     * @return float entre 0 y 1; 1 si no hay palabras
     */
    public function fraccionConocida(array $palabras): float
    {
        if ($palabras === []) {
            return 1.0;
        }
        $conocidas = 0;
        foreach ($palabras as $terminos) {
            foreach ($terminos as $t) {
                if (isset($this->idf[$t])) {
                    $conocidas++;
                    break;
                }
            }
        }
        return $conocidas / count($palabras);
    }

    /**
     * Pasajes más parecidos a la consulta, del más parecido al menos parecido.
     *
     * @param list<string> $terminos términos ya normalizados (Normalizador::terminos)
     * @return list<array{pasaje:int, puntaje:float}>
     */
    public function buscar(array $terminos, int $k = 3): array
    {
        $consulta = $this->vector($terminos);
        $resultados = [];
        foreach ($this->vectores as $i => $vector) {
            $puntaje = 0.0;
            foreach ($consulta as $t => $peso) {
                if (isset($vector[(string) $t])) {
                    $puntaje += $peso * $vector[(string) $t];
                }
            }
            if ($puntaje > 0.0) {
                $resultados[] = ['pasaje' => $i, 'puntaje' => $puntaje];
            }
        }
        // Solo se ordenan los que comparten alguna palabra con la consulta (casi siempre una fracción del libro). Los demás
        // tienen puntaje 0 y, a igual puntaje, van por orden de pasaje: si hacen falta para llegar a k, se agregan al final.
        $k = max(0, $k);
        if ($k > 0 && $k * 4 < count($resultados)) {
            // Para pocos resultados no hace falta ordenarlos todos: el k-ésimo puntaje (se ordenan solo los puntajes, sin comparador)
            // deja fuera a los que no entran, y los empatados con él se quedan y se ordenan por pasaje, como siempre.
            $puntajes = array_column($resultados, 'puntaje');
            rsort($puntajes);
            $corte = $puntajes[$k - 1];
            $resultados = array_values(array_filter($resultados, static fn (array $r): bool => $r['puntaje'] >= $corte));
        }
        $resultados = array_slice(self::ordenados($resultados), 0, $k);
        if (count($resultados) < $k) {
            $con = array_flip(array_column($resultados, 'pasaje'));
            foreach (array_keys($this->vectores) as $i) {
                if (!isset($con[$i])) {
                    $resultados[] = ['pasaje' => $i, 'puntaje' => 0.0];
                    if (count($resultados) >= $k) {
                        break;
                    }
                }
            }
        }
        return $resultados;
    }

    /**
     * Pasajes más parecidos a la consulta por BM25, del mejor al peor, solo los que tienen alguna de sus palabras. Mismo formato
     * que buscar(), pero su puntaje no es un coseno (no sirve para el umbral). Se suma por término, en orden de aparición, como
     * la versión en Java.
     *
     * @param list<string> $terminos términos ya normalizados
     * @return list<array{pasaje:int, puntaje:float}>
     */
    public function buscarBm25(array $terminos, int $k = 3): array
    {
        $n = count($this->terminosDe);
        if ($this->posteo === null) {
            $this->posteo = [];
            foreach ($this->terminosDe as $i => $ts) {
                foreach (array_count_values($ts) as $t => $veces) {
                    $this->posteo[(string) $t][] = [$i, $veces];
                }
            }
        }
        $media = $n > 0 ? array_sum(array_map('count', $this->terminosDe)) / $n : 0.0;
        $puntajes = [];
        foreach (array_unique($terminos) as $t) {
            $lista = $this->posteo[$t] ?? null;
            if ($lista === null) {
                continue;
            }
            $idf = log(1.0 + ($n - count($lista) + 0.5) / (count($lista) + 0.5));
            foreach ($lista as [$i, $veces]) {
                $largo = count($this->terminosDe[$i]);
                $puntajes[$i] = ($puntajes[$i] ?? 0.0)
                    + $idf * $veces * (self::BM25_K1 + 1.0) / ($veces + self::BM25_K1 * (1.0 - self::BM25_B + self::BM25_B * $largo / $media));
            }
        }
        $resultados = [];
        foreach ($puntajes as $i => $puntaje) {
            $resultados[] = ['pasaje' => $i, 'puntaje' => $puntaje];
        }
        $resultados = self::ordenados($resultados);
        return array_slice($resultados, 0, max(0, $k));
    }

    /**
     * Reordena resultados por cobertura: el puntaje de cada pasaje se multiplica por 1 + $peso × (la parte del idf de los
     * términos de la consulta que el pasaje contiene). El coseno ya premia las palabras en común, pero no que estén todas.
     * Solo lo usa la búsqueda de libro largo (la versión en Java hace lo mismo, en el mismo orden).
     *
     * @param list<array{pasaje:int, puntaje:float}> $resultados
     * @param list<string> $terminos
     * @return list<array{pasaje:int, puntaje:float}> del mejor al peor, con el puntaje ya ajustado
     */
    public function reordenarPorCobertura(array $resultados, array $terminos, float $peso): array
    {
        $idf = [];
        foreach (array_unique($terminos) as $t) {
            if (isset($this->idf[$t])) {
                $idf[$t] = $this->idf[$t];
            }
        }
        $total = array_sum($idf);
        if ($total <= 0.0 || $peso <= 0.0) {
            return $resultados;
        }
        foreach ($resultados as $i => $r) {
            $dentro = 0.0;
            foreach ($idf as $t => $valor) {
                if (isset($this->vectores[$r['pasaje']][(string) $t])) {
                    $dentro += $valor;
                }
            }
            $resultados[$i]['puntaje'] = $r['puntaje'] * (1.0 + $peso * $dentro / $total);
        }
        $resultados = self::ordenados($resultados);
        return $resultados;
    }

    /**
     * Reordena por proximidad: multiplica el puntaje por 1 + peso × k / tramo, con k los términos distintos de la consulta
     * que el pasaje tiene (al menos 2) y tramo la menor cantidad de términos seguidos del pasaje que los contiene a todos.
     * Vale 1 si están pegados y baja si están lejos. Solo lo usa la búsqueda de libro largo (Java hace lo mismo).
     *
     * @param list<array{pasaje:int, puntaje:float}> $resultados
     * @param list<string> $terminos
     * @return list<array{pasaje:int, puntaje:float}>
     */
    public function reordenarPorProximidad(array $resultados, array $terminos, float $peso): array
    {
        if ($peso <= 0.0) {
            return $resultados;
        }
        $buscados = array_flip(array_unique($terminos));
        foreach ($resultados as $i => $r) {
            $puestos = [];
            foreach ($this->terminosDe[$r['pasaje']] as $pos => $t) {
                if (isset($buscados[$t])) {
                    $puestos[] = [$pos, $t];
                }
            }
            $k = count(array_unique(array_column($puestos, 1)));
            if ($k < 2) {
                continue;
            }
            $cuenta = [];
            $dentro = 0;
            $mejor = PHP_INT_MAX;
            $ini = 0;
            foreach ($puestos as $fin => [$pf, $tf]) {
                $cuenta[$tf] = ($cuenta[$tf] ?? 0) + 1;
                if ($cuenta[$tf] === 1) {
                    $dentro++;
                }
                while ($dentro === $k) {
                    $mejor = min($mejor, $pf - $puestos[$ini][0] + 1);
                    $ti = $puestos[$ini][1];
                    if (--$cuenta[$ti] === 0) {
                        $dentro--;
                    }
                    $ini++;
                }
            }
            $resultados[$i]['puntaje'] = $r['puntaje'] * (1.0 + $peso * $k / $mejor);
        }
        $resultados = self::ordenados($resultados);
        return $resultados;
    }

    /**
     * Del puntaje más alto al más bajo; a igual puntaje, el pasaje de número menor (el primero gana). Lo comparten todas las búsquedas.
     *
     * @param list<array{pasaje:int, puntaje:float}> $resultados
     * @return list<array{pasaje:int, puntaje:float}>
     */
    private static function ordenados(array $resultados): array
    {
        usort(
            $resultados,
            static fn (array $a, array $b): int => ($b['puntaje'] <=> $a['puntaje']) ?: ($a['pasaje'] <=> $b['pasaje']),
        );
        return $resultados;
    }

    /**
     * @param list<string> $terminos
     * @return array<string,float> peso normalizado por término, en orden de aparición
     */
    private function vector(array $terminos): array
    {
        $v = [];
        foreach ($terminos as $t) {
            if (!isset($this->idf[$t])) {
                continue;
            }
            $v[$t] = ($v[$t] ?? 0.0) + 1.0;
        }
        $norma = 0.0;
        foreach ($v as $t => $frecuencia) {
            $v[$t] = $frecuencia * $this->idf[(string) $t];
            $norma += $v[$t] * $v[$t];
        }
        $norma = sqrt($norma);
        if ($norma > 0.0) {
            foreach ($v as $t => $peso) {
                $v[$t] = $peso / $norma;
            }
        }
        return $v;
    }
}
