<?php
declare(strict_types=1);

namespace ChatLibros\Medicion;

use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;

/**
 * Preguntas de prueba hechas a partir del propio libro, para medir con miles en vez de con las ocho que se escriben a mano
 * (con tan pocas, un cambio de algoritmo no se distingue del ruido). Lo usa bin/generar-preguntas.php; el resultado se mide
 * con bin/medir.php.
 *
 * - **Con respuesta:** se toma una oración, su palabra más rara (que está en dos capítulos como mucho) es la clave, y la
 *   pregunta son tres o cuatro de las demás palabras de esa oración. La respuesta correcta son los capítulos con la clave.
 *   La clave no va en la pregunta, pero las demás palabras sí salen del pasaje: las preguntas reales comparten menos
 *   vocabulario con él, así que el acierto absoluto es optimista. Sirve para comparar variantes del algoritmo entre sí.
 * - **Sin respuesta:** tres palabras de otro libro que no están en este. El chat debería callar.
 *
 * Es determinista: la misma semilla da las mismas preguntas (un generador propio, no mt_rand, para no depender de la versión de PHP).
 */
final class GeneradorDePreguntas
{
    /** La clave está, como mucho, en tantos capítulos (los que Aciertos::MAX_CAPITULOS_CORRECTOS admite, menos uno de margen). */
    private const MAX_CAPITULOS_DE_LA_CLAVE = 2;

    private const MIN_PALABRAS_DE_LA_PREGUNTA = 2;

    /** Una palabra corriente, para el ruido, está al menos en tantos capítulos. */
    private const MIN_CAPITULOS_DEL_RUIDO = 3;

    private const MAX_PALABRAS_DE_LA_PREGUNTA = 4;

    /** Una oración tiene que traer al menos tantas palabras con contenido (la clave y las de la pregunta). */
    private const MIN_PALABRAS_DE_LA_ORACION = 4;

    private int $estado;

    private Idioma $idioma;

    /** @var array<string,int> en cuántos capítulos está cada palabra (normalizada) */
    private array $capitulosPorPalabra = [];

    public function __construct(private readonly Libro $libro, int $semilla = 1)
    {
        $this->estado = ($semilla & 0x7FFFFFFF) ?: 0x9E3779B9; // con estado 0, xorshift da siempre 0
        $this->idioma = Idioma::cargar($libro->idioma);
        $capitulos = [];
        foreach ($libro->pasajes as $pasaje) {
            foreach ($this->idioma->formas($pasaje['texto']) as [$palabra]) {
                $capitulos[$palabra][$pasaje['capitulo']] = true;
            }
        }
        foreach ($capitulos as $palabra => $donde) {
            $this->capitulosPorPalabra[(string) $palabra] = count($donde);
        }
    }

    /**
     * @param int $ruido palabras corrientes del libro (en tres capítulos o más) que se suman a cada pregunta aunque no estén en
     *        el pasaje: así la pregunta ya no comparte todo su vocabulario con la respuesta, como pasa con una pregunta de verdad
     * @return list<array{pregunta:string, claves:list<string>}> hasta $cantidad preguntas con respuesta (menos si el libro no da para tantas)
     */
    public function conRespuesta(int $cantidad, int $ruido = 0): array
    {
        $comunes = [];
        if ($ruido > 0) {
            foreach ($this->capitulosPorPalabra as $palabra => $en) {
                if ($en >= self::MIN_CAPITULOS_DEL_RUIDO && mb_strlen((string) $palabra) >= self::minimoDeLetras($this->idioma)) {
                    $comunes[] = (string) $palabra;
                }
            }
            sort($comunes);
        }
        $orden = $this->barajar(array_keys($this->libro->pasajes));
        $preguntas = [];
        foreach ($orden as $i) {
            if (count($preguntas) >= $cantidad) {
                break;
            }
            $pregunta = $this->deUnPasaje($this->libro->pasajes[$i]['texto']);
            if ($pregunta !== null) {
                if ($comunes !== []) {
                    $palabras = explode(' ', $pregunta['pregunta']);
                    for ($k = 0; $k < $ruido; $k++) {
                        $palabras[] = $comunes[$this->siguiente(count($comunes))];
                    }
                    $pregunta['pregunta'] = implode(' ', $this->barajar($palabras));
                }
                $preguntas[] = $pregunta;
            }
        }
        return $preguntas;
    }

    /**
     * @return list<string> hasta $cantidad preguntas que este libro no puede responder: palabras de $otro que no están en él
     */
    public function sinRespuesta(Libro $otro, int $cantidad): array
    {
        $idiomaOtro = Idioma::cargar($otro->idioma);
        $ajenas = [];
        foreach ($otro->pasajes as $pasaje) {
            foreach ($idiomaOtro->formas($pasaje['texto']) as [$palabra, $escrita]) {
                if (!isset($this->capitulosPorPalabra[$palabra]) && mb_strlen($escrita) >= self::minimoDeLetras($idiomaOtro)) {
                    $ajenas[$palabra] = $escrita;
                }
            }
        }
        $ajenas = $this->barajar(array_values($ajenas));
        $preguntas = [];
        foreach (array_chunk($ajenas, 3) as $trozo) {
            if (count($preguntas) >= $cantidad || count($trozo) < 3) {
                break;
            }
            $preguntas[] = implode(' ', $trozo);
        }
        return $preguntas;
    }

    /**
     * @return array{pregunta:string, claves:list<string>}|null
     */
    private function deUnPasaje(string $texto): ?array
    {
        $oraciones = $this->barajar(preg_split('/(?<=[.!?;。！？；])\s*/u', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        foreach ($oraciones as $oracion) {
            $palabras = [];
            foreach ($this->idioma->formas($oracion) as [$palabra, $escrita]) {
                $palabras[$palabra] ??= $escrita;
            }
            if (count($palabras) < self::MIN_PALABRAS_DE_LA_ORACION) {
                continue;
            }
            $clave = $this->laMasRara($palabras);
            if ($clave === null) {
                continue;
            }
            $otras = $palabras;
            unset($otras[$clave]);
            $otras = $this->barajar(array_values($otras));
            $cuantas = min(self::MAX_PALABRAS_DE_LA_PREGUNTA, max(self::MIN_PALABRAS_DE_LA_PREGUNTA, intdiv(count($otras), 2)));
            $elegidas = array_slice($otras, 0, $cuantas);
            if (count($elegidas) < self::MIN_PALABRAS_DE_LA_PREGUNTA) {
                continue;
            }
            return ['pregunta' => implode(' ', $elegidas), 'claves' => [$palabras[$clave]]];
        }
        return null;
    }

    /**
     * La palabra de la oración que está en menos capítulos (a igual número, la más larga; a igual largo, la primera), si está en
     * MAX_CAPITULOS_DE_LA_CLAVE o menos y tiene cuatro letras o más (en chino y japonés, los pares ya tienen dos caracteres).
     *
     * @param array<string,string> $palabras normalizada → escrita
     */
    private function laMasRara(array $palabras): ?string
    {
        $mejor = null;
        $minimo = self::minimoDeLetras($this->idioma);
        foreach ($palabras as $palabra => $escrita) {
            $en = $this->capitulosPorPalabra[(string) $palabra] ?? 0;
            if ($en < 1 || $en > self::MAX_CAPITULOS_DE_LA_CLAVE || mb_strlen($escrita) < $minimo) {
                continue;
            }
            if ($mejor === null || $en < $mejor[1] || ($en === $mejor[1] && mb_strlen($escrita) > mb_strlen($palabras[$mejor[0]]))) {
                $mejor = [(string) $palabra, $en];
            }
        }
        return $mejor[0] ?? null;
    }

    /** Desde cuántas letras sirve una palabra para una pregunta: en chino y japonés las «palabras» son pares de caracteres. */
    private static function minimoDeLetras(Idioma $idioma): int
    {
        return $idioma->escritura === 'cjk' ? 2 : 4;
    }

    /**
     * Fisher-Yates con el generador propio.
     *
     * @template T
     * @param list<T> $lista
     * @return list<T>
     */
    private function barajar(array $lista): array
    {
        for ($i = count($lista) - 1; $i > 0; $i--) {
            $j = $this->siguiente($i + 1);
            [$lista[$i], $lista[$j]] = [$lista[$j], $lista[$i]];
        }
        return array_values($lista);
    }

    /** Un entero de 0 a $tope - 1 (xorshift de 32 bits: igual en toda versión de PHP de 64 bits). */
    private function siguiente(int $tope): int
    {
        $x = $this->estado;
        $x ^= ($x << 13) & 0xFFFFFFFF;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & 0xFFFFFFFF;
        $this->estado = $x & 0xFFFFFFFF;
        return $this->estado % $tope;
    }
}
