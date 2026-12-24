<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

/**
 * Índice TF-IDF con similitud coseno sobre los pasajes de un libro.
 *
 * idf(t) = ln((N + 1) / (df(t) + 1)) + 1, y cada pasaje y cada consulta se normalizan a
 * longitud 1. Los empates se resuelven por el número de pasaje (el primero gana).
 * La versión en Java (java/src/chatlibros/Indice.java) suma en el mismo orden, para que
 * los puntajes coincidan con `pruebas/datos/vectores.tsv`.
 *
 * Es un índice invertido: de cada término se guarda en qué pasajes está y cuántas veces, así que una pregunta solo mira los
 * pasajes que tienen alguna de sus palabras. Los datos van en un IndiceCompacto, del que se saca cada término la primera vez
 * que se pide.
 */
final class Indice
{
    private readonly IndiceCompacto $datos;

    /** @var array<string,array<int,int>> término → pasaje → cuántas veces está en él, de los que ya se pidieron */
    private array $posteo = [];

    /** @var list<float> la longitud del vector de cada pasaje (por la que se divide para que mida 1) */
    private array $normas = [];

    /** @var list<int> cuántos términos tiene cada pasaje */
    private array $largos = [];

    /** Cuántos términos tiene un pasaje en promedio. */
    private float $largoMedio;

    /** Parámetros de BM25: saturación de la frecuencia del término y peso de la longitud del pasaje. */
    public const BM25_K1 = 1.2;
    public const BM25_B = 0.75;

    /**
     * @param IndiceCompacto|iterable<list<string>> $pasajes términos normalizados de cada pasaje, o el índice ya armado
     */
    public function __construct(IndiceCompacto|iterable $pasajes)
    {
        $this->datos = $pasajes instanceof IndiceCompacto ? $pasajes : IndiceCompacto::armar($pasajes);
        $this->normas = $this->datos->normas();
        $this->largos = $this->datos->largos();
        $this->largoMedio = $this->largos !== [] ? array_sum($this->largos) / count($this->largos) : 0.0;
    }

    /** El idf de un término que está en $enCuantos de $n pasajes. */
    public static function idf(int $n, int $enCuantos): float
    {
        return log(($n + 1) / ($enCuantos + 1)) + 1.0;
    }

    /** El idf de un término sobre los pasajes (lo raro pesa más); null si no está en ninguno. */
    public function peso(string $termino): ?float
    {
        $donde = $this->posteoDe($termino);
        return $donde === [] ? null : self::idf(count($this->largos), count($donde));
    }

    /** El índice sin lo que se saca de él al usarlo, para guardarlo. */
    public function datos(): IndiceCompacto
    {
        return $this->datos;
    }

    /** @return array<int,int> pasaje → cuántas veces está el término en él */
    private function posteoDe(string $termino): array
    {
        return $this->posteo[$termino] ??= $this->datos->posteoDe($termino);
    }

    /**
     * En qué pasajes está una idea (una palabra o cualquiera de sus sinónimos) y cuántas veces, sumando las de todos.
     *
     * @param string|list<string> $idea
     * @return array<int,int> pasaje → veces
     */
    private function posteoDeIdea(string|array $idea): array
    {
        $terminos = array_values(array_unique((array) $idea));
        if (count($terminos) === 1) {
            return $this->posteoDe($terminos[0]);
        }
        $junto = [];
        foreach ($terminos as $t) {
            foreach ($this->posteoDe($t) as $pasaje => $veces) {
                $junto[$pasaje] = ($junto[$pasaje] ?? 0) + $veces;
            }
        }
        return $junto;
    }

    /**
     * Las ideas de una consulta sin repetir, en orden de aparición.
     *
     * @param list<string|list<string>> $ideas
     * @return list<string|list<string>>
     */
    private static function sinRepetir(array $ideas): array
    {
        $distintas = [];
        foreach ($ideas as $idea) {
            $distintas[implode("\0", (array) $idea)] ??= $idea;
        }
        return array_values($distintas);
    }

    /**
     * El idf de cada término que está en el libro, sin repetir y en orden de aparición.
     *
     * @param list<string> $terminos
     * @return array<int|string,float>
     */
    private function pesosDe(array $terminos): array
    {
        $pesos = [];
        foreach (array_unique($terminos) as $t) {
            $peso = $this->peso($t);
            if ($peso !== null) {
                $pesos[$t] = $peso;
            }
        }
        return $pesos;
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
                if ($this->posteoDe($t) !== []) {
                    $conocidas++;
                    break;
                }
            }
        }
        return $conocidas / count($palabras);
    }

    /**
     * En qué parte de los pasajes está la palabra de la consulta que más aparece en el libro (contando sus sinónimos). Si es
     * mínima, ninguna es tema del libro: las que conoce, las dice de paso.
     *
     * @param list<list<string>> $palabras cada una, con los términos que la representan (ella misma y sus sinónimos)
     * @return float entre 0 y 1; 0 si no conoce ninguna
     */
    public function presenciaMaxima(array $palabras): float
    {
        $max = 0;
        foreach ($palabras as $terminos) {
            $max = max($max, count($this->posteoDeIdea($terminos)));
        }
        return $max / max(1, count($this->largos));
    }

    /**
     * Pasajes más parecidos a la consulta, del más parecido al menos parecido.
     *
     * @param list<string> $terminos términos ya normalizados (Idioma::terminos)
     * @return list<array{pasaje:int, puntaje:float}>
     */
    public function buscar(array $terminos, int $k = 3): array
    {
        $resultados = self::comoResultados($this->cosenos($terminos));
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
            for ($i = 0, $n = count($this->largos); $i < $n && count($resultados) < $k; $i++) {
                if (!isset($con[$i])) {
                    $resultados[] = ['pasaje' => $i, 'puntaje' => 0.0];
                }
            }
        }
        return $resultados;
    }

    /**
     * El coseno de la consulta con cada pasaje que tiene alguna de sus palabras (los demás valen 0 y no salen), sin ordenar.
     * Se suma por término, en el orden en que aparecen en la consulta.
     *
     * @param list<string> $terminos términos ya normalizados
     * @return array<int,float> pasaje → coseno
     */
    public function cosenos(array $terminos): array
    {
        $pesos = $this->pesosDe($terminos);
        $veces = array_intersect_key(array_count_values($terminos), $pesos);
        $norma = self::norma($veces, $pesos);
        $cosenos = [];
        foreach ($veces as $t => $enConsulta) {
            $idf = $pesos[$t];
            $peso = $enConsulta * $idf / $norma;
            foreach ($this->posteoDe((string) $t) as $i => $enPasaje) {
                $cosenos[$i] = ($cosenos[$i] ?? 0.0) + $peso * ($enPasaje * $idf / $this->normas[$i]);
            }
        }
        return $cosenos;
    }

    /**
     * Pasajes más parecidos a la consulta por BM25, del mejor al peor, solo los que tienen alguna de sus palabras. Mismo formato
     * que buscar(), pero su puntaje no es un coseno (no sirve para el umbral). Se suma por término, en orden de aparición, como
     * la versión en Java.
     *
     * Una palabra y sus sinónimos son una sola idea: cuentan como si fueran la misma palabra. Sumados por separado, ganaría el
     * pasaje que los trae todos sobre el que trae las demás palabras de la pregunta.
     *
     * @param list<string|list<string>> $ideas términos ya normalizados, o listas de términos que dicen lo mismo
     * @return list<array{pasaje:int, puntaje:float}>
     */
    public function buscarBm25(array $ideas, int $k = 3): array
    {
        $n = count($this->largos);
        $puntajes = [];
        foreach (self::sinRepetir($ideas) as $idea) {
            $lista = $this->posteoDeIdea($idea);
            if ($lista === []) {
                continue;
            }
            $idf = log(1.0 + ($n - count($lista) + 0.5) / (count($lista) + 0.5));
            foreach ($lista as $i => $veces) {
                $puntajes[$i] = ($puntajes[$i] ?? 0.0)
                    + $idf * $veces * (self::BM25_K1 + 1.0) / ($veces + self::BM25_K1 * (1.0 - self::BM25_B + self::BM25_B * $this->largos[$i] / $this->largoMedio));
            }
        }
        return array_slice(self::ordenados(self::comoResultados($puntajes)), 0, max(0, $k));
    }

    /**
     * Reordena resultados por cobertura: el puntaje de cada pasaje se multiplica por 1 + $peso × (la parte del idf de los
     * ideas de la consulta que el pasaje contiene, sea con la palabra o con un sinónimo). El coseno ya premia las palabras en común, pero no que estén todas.
     * Solo lo usa la búsqueda de libro largo (la versión en Java hace lo mismo, en el mismo orden).
     *
     * @param list<array{pasaje:int, puntaje:float}> $resultados
     * @param list<string|list<string>> $ideas ver buscarBm25
     * @return list<array{pasaje:int, puntaje:float}> del mejor al peor, con el puntaje ya ajustado
     */
    public function reordenarPorCobertura(array $resultados, array $ideas, float $peso): array
    {
        $donde = array_values(array_filter(array_map($this->posteoDeIdea(...), self::sinRepetir($ideas)), static fn (array $p): bool => $p !== []));
        $idf = array_map(fn (array $pasajes): float => self::idf(count($this->largos), count($pasajes)), $donde);
        $total = array_sum($idf);
        if ($total <= 0.0 || $peso <= 0.0) {
            return $resultados;
        }
        foreach ($resultados as $i => $r) {
            $dentro = 0.0;
            foreach ($idf as $n => $valor) {
                if (isset($donde[$n][$r['pasaje']])) {
                    $dentro += $valor;
                }
            }
            $resultados[$i]['puntaje'] = $r['puntaje'] * (1.0 + $peso * $dentro / $total);
        }
        return self::ordenados($resultados);
    }

    /**
     * Reordena por proximidad: multiplica el puntaje por 1 + peso × k / tramo, con k las ideas distintas de la consulta
     * que el pasaje tiene (al menos 2) y tramo la menor cantidad de términos seguidos del pasaje que los contiene a todos.
     * Vale 1 si están pegados y baja si están lejos. Solo lo usa la búsqueda de libro largo (la versión en Java hace lo mismo).
     *
     * @param list<array{pasaje:int, puntaje:float}> $resultados
     * @param list<string|list<string>> $ideas ver buscarBm25
     * @return list<array{pasaje:int, puntaje:float}>
     */
    public function reordenarPorProximidad(array $resultados, array $ideas, float $peso): array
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
        foreach ($resultados as $i => $r) {
            $puestos = [];
            foreach ($this->datos->terminosDe($r['pasaje']) as $pos => $t) {
                if (isset($buscados[$t])) {
                    $puestos[] = [$pos, $buscados[$t]];
                }
            }
            $k = count(array_unique(array_column($puestos, 1)));
            if ($k < 2) {
                continue;
            }
            $resultados[$i]['puntaje'] = $r['puntaje'] * (1.0 + $peso * $k / self::tramoMinimo($puestos, $k));
        }
        return self::ordenados($resultados);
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

    /**
     * @param array<int,float> $puntajes pasaje → puntaje
     * @return list<array{pasaje:int, puntaje:float}>
     */
    private static function comoResultados(array $puntajes): array
    {
        $resultados = [];
        foreach ($puntajes as $i => $puntaje) {
            $resultados[] = ['pasaje' => $i, 'puntaje' => $puntaje];
        }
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
     * La longitud del vector TF-IDF de unos términos.
     *
     * @param array<int|string,int> $veces cuántas veces está cada uno, en orden de aparición (el orden de la suma importa)
     * @param array<int|string,float> $idf el de cada uno
     */
    public static function norma(array $veces, array $idf): float
    {
        $suma = 0.0;
        foreach ($veces as $t => $cuantas) {
            $peso = $cuantas * $idf[$t];
            $suma += $peso * $peso;
        }
        return sqrt($suma);
    }
}
