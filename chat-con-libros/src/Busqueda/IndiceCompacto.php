<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

/**
 * Los datos de un Indice en unas pocas cadenas de bytes: en qué pasajes está cada término y cuántas veces, y los términos de
 * cada pasaje. Ocupa una fracción de lo que ocuparían como arrays de PHP (en un libro largo en chino, decenas de MB en vez de
 * cientos), se guarda en disco tal cual (ver CacheDeTerminos) y de él se lee solo lo que pide cada pregunta.
 *
 * Los números van en 4 bytes sin signo («V») y las normas en 8 («e», que no pierde precisión), iguales en cualquier máquina.
 */
final class IndiceCompacto
{
    /** Las secciones, en el orden en que se guardan. */
    public const SECCIONES = ['vocabulario', 'fichas', 'posteo', 'terminos', 'finales', 'normas'];

    /** Bytes de la ficha de un término: dónde empieza en el vocabulario, su largo, dónde empieza su posteo y en cuántos pasajes está. */
    private const FICHA = 16;

    /**
     * @param string $vocabulario los términos distintos, por orden de bytes, pegados
     * @param string $fichas una por término del vocabulario, en el mismo orden
     * @param string $posteo por término: el pasaje y cuántas veces está en él, por orden de pasaje
     * @param string $terminos los términos de cada pasaje, en orden, separados por tabuladores
     * @param string $finales por pasaje: dónde terminan sus términos y cuántos lleva el libro hasta ahí
     * @param string $normas por pasaje: la longitud de su vector
     */
    private function __construct(
        private readonly string $vocabulario,
        private readonly string $fichas,
        private readonly string $posteo,
        private readonly string $terminos,
        private readonly string $finales,
        private readonly string $normas,
    ) {
    }

    /**
     * @param iterable<list<string>> $pasajes términos normalizados de cada pasaje; se recorre una sola vez
     */
    public static function armar(iterable $pasajes): self
    {
        $posteoDe = [];
        $enBytes = []; // los números de veces se repiten: cada uno se convierte una sola vez
        $terminos = $finales = '';
        $n = $total = 0;
        foreach ($pasajes as $delPasaje) {
            $numero = pack('V', $n);
            foreach (array_count_values($delPasaje) as $t => $veces) {
                $posteoDe[$t] ??= '';
                $posteoDe[$t] .= $numero . ($enBytes[$veces] ??= pack('V', $veces));
            }
            $terminos .= implode("\t", $delPasaje);
            $total += count($delPasaje);
            $finales .= pack('VV', strlen($terminos), $total);
            $n++;
        }
        ksort($posteoDe, SORT_STRING);
        $vocabulario = $fichas = $posteo = '';
        foreach ($posteoDe as $t => $bytes) {
            $t = (string) $t;
            $fichas .= pack('V4', strlen($vocabulario), strlen($t), strlen($posteo), intdiv(strlen($bytes), 8));
            $vocabulario .= $t;
            $posteo .= $bytes;
        }
        unset($posteoDe);
        $sinNormas = new self($vocabulario, $fichas, $posteo, $terminos, $finales, '');
        return new self($vocabulario, $fichas, $posteo, $terminos, $finales, $sinNormas->calcularNormas($n));
    }

    /**
     * @param array<string,string> $secciones las de secciones()
     * @return self|null null si no son las de un índice de $pasajes pasajes
     */
    public static function desdeSecciones(array $secciones, int $pasajes): ?self
    {
        if (array_keys($secciones) !== self::SECCIONES || strlen($secciones['normas']) !== $pasajes * 8 || strlen($secciones['finales']) !== $pasajes * 8) {
            return null;
        }
        return new self(...$secciones);
    }

    /** @return array<string,string> */
    public function secciones(): array
    {
        return array_combine(self::SECCIONES, [$this->vocabulario, $this->fichas, $this->posteo, $this->terminos, $this->finales, $this->normas]);
    }

    /** Cuántos pasajes tiene. */
    public function pasajes(): int
    {
        return intdiv(strlen($this->finales), 8);
    }

    /**
     * En qué pasajes está un término y cuántas veces en cada uno, por orden de pasaje; vacío si no está en ninguno.
     *
     * @return array<int,int> pasaje → veces
     */
    public function posteoDe(string $termino): array
    {
        $bajo = 0;
        $alto = intdiv(strlen($this->fichas), self::FICHA) - 1;
        while ($bajo <= $alto) {
            $medio = intdiv($bajo + $alto, 2);
            [$inicio, $largo, $desde, $cuantos] = self::numeros($this->fichas, $medio * self::FICHA, 4);
            $orden = strcmp($termino, substr($this->vocabulario, $inicio, $largo));
            if ($orden === 0) {
                $pares = array_chunk(self::numeros($this->posteo, $desde, $cuantos * 2), 2);
                return array_column($pares, 1, 0);
            }
            [$bajo, $alto] = $orden < 0 ? [$bajo, $medio - 1] : [$medio + 1, $alto];
        }
        return [];
    }

    /** @return list<string> los términos de un pasaje, en orden */
    public function terminosDe(int $pasaje): array
    {
        [$desde, $antes] = $pasaje > 0 ? self::numeros($this->finales, ($pasaje - 1) * 8, 2) : [0, 0];
        [$hasta, $acumulados] = self::numeros($this->finales, $pasaje * 8, 2);
        return $acumulados === $antes ? [] : explode("\t", substr($this->terminos, $desde, $hasta - $desde));
    }

    /** @return list<int> cuántos términos tiene cada pasaje */
    public function largos(): array
    {
        $largos = [];
        $antes = 0;
        foreach (array_chunk(self::numeros($this->finales, 0, $this->pasajes() * 2), 2) as [, $acumulados]) {
            $largos[] = $acumulados - $antes;
            $antes = $acumulados;
        }
        return $largos;
    }

    /** @return list<float> la longitud del vector de cada pasaje */
    public function normas(): array
    {
        return $this->normas === '' ? [] : array_values(unpack('e*', $this->normas) ?: []);
    }

    /** Las normas de todos los pasajes, sumando los términos de cada uno en orden de aparición (el orden de la suma importa). */
    private function calcularNormas(int $n): string
    {
        $idf = [];
        for ($i = 0, $cuantas = strlen($this->fichas); $i < $cuantas; $i += self::FICHA) {
            [$inicio, $largo, , $enCuantos] = self::numeros($this->fichas, $i, 4);
            $idf[substr($this->vocabulario, $inicio, $largo)] = Indice::idf($n, $enCuantos);
        }
        $normas = '';
        for ($i = 0; $i < $n; $i++) {
            $normas .= pack('e', Indice::norma(array_count_values($this->terminosDe($i)), $idf));
        }
        return $normas;
    }

    /** @return list<int> $cuantos números de 4 bytes desde un lugar */
    private static function numeros(string $bytes, int $desde, int $cuantos): array
    {
        return $cuantos === 0 ? [] : array_values(unpack("V$cuantos", $bytes, $desde) ?: []);
    }
}
