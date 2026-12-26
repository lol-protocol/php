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

    private Azar $azar;

    private Idioma $idioma;

    /** @var array<string,int> en cuántos capítulos está cada palabra (normalizada) */
    private array $capitulosPorPalabra = [];

    public function __construct(private readonly Libro $libro, int $semilla = 1)
    {
        $this->azar = new Azar($semilla);
        $this->idioma = $libro->perfil();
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
        $corrientes = $ruido > 0 ? $this->palabrasCorrientes() : [];
        $preguntas = [];
        foreach ($this->azar->barajar(array_keys($this->libro->pasajes)) as $i) {
            if (count($preguntas) >= $cantidad) {
                break;
            }
            $pregunta = $this->deUnPasaje($this->libro->pasajes[$i]['texto']);
            if ($pregunta !== null) {
                if ($corrientes !== []) {
                    $pregunta['pregunta'] = $this->conRuido($pregunta['pregunta'], $corrientes, $ruido);
                }
                $preguntas[] = $pregunta;
            }
        }
        return $preguntas;
    }

    /** @return list<string> las que están en MIN_CAPITULOS_DEL_RUIDO capítulos o más, en orden alfabético */
    private function palabrasCorrientes(): array
    {
        $corrientes = [];
        foreach ($this->capitulosPorPalabra as $palabra => $enCuantos) {
            if ($enCuantos >= self::MIN_CAPITULOS_DEL_RUIDO && mb_strlen((string) $palabra) >= self::minimoDeLetras($this->idioma)) {
                $corrientes[] = (string) $palabra;
            }
        }
        sort($corrientes);
        return $corrientes;
    }

    /** @param non-empty-list<string> $corrientes */
    private function conRuido(string $pregunta, array $corrientes, int $cuantas): string
    {
        $palabras = explode(' ', $pregunta);
        for ($k = 0; $k < $cuantas; $k++) {
            $palabras[] = $corrientes[$this->azar->siguiente(count($corrientes))];
        }
        return implode(' ', $this->azar->barajar($palabras));
    }

    /**
     * @return list<string> hasta $cantidad preguntas que este libro no puede responder: palabras de $otro que no están en él
     */
    public function sinRespuesta(Libro $otro, int $cantidad): array
    {
        $idiomaOtro = $otro->perfil();
        $ajenas = [];
        foreach ($otro->pasajes as $pasaje) {
            foreach ($idiomaOtro->formas($pasaje['texto']) as [$palabra, $escrita]) {
                if (!isset($this->capitulosPorPalabra[$palabra]) && mb_strlen($escrita) >= self::minimoDeLetras($idiomaOtro)) {
                    $ajenas[$palabra] = $escrita;
                }
            }
        }
        $ajenas = $this->azar->barajar(array_values($ajenas));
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
        $oraciones = $this->azar->barajar(preg_split('/(?<=[.!?;。！？；])\s*/u', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: []);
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
            $otras = $this->azar->barajar(array_values($otras));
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
            $enCuantos = $this->capitulosPorPalabra[(string) $palabra] ?? 0;
            if ($enCuantos < 1 || $enCuantos > self::MAX_CAPITULOS_DE_LA_CLAVE || mb_strlen($escrita) < $minimo) {
                continue;
            }
            if ($mejor === null || $enCuantos < $mejor[1] || ($enCuantos === $mejor[1] && mb_strlen($escrita) > mb_strlen($palabras[$mejor[0]]))) {
                $mejor = [(string) $palabra, $enCuantos];
            }
        }
        return $mejor[0] ?? null;
    }

    /** Desde cuántas letras sirve una palabra para una pregunta: en chino y japonés las «palabras» son pares de caracteres. */
    private static function minimoDeLetras(Idioma $idioma): int
    {
        return $idioma->esCjk() ? 2 : 4;
    }
}
