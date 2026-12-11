<?php
declare(strict_types=1);

namespace ChatLibros\Chat;

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Busqueda\CacheDeTerminos;
use ChatLibros\Busqueda\Indice;
use ChatLibros\Estilo\Modernizador;
use ChatLibros\Estilo\Parafraseador;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Texto\Equivalencias;
use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Sinonimos;

/**
 * Responde preguntas sobre un libro citando sus pasajes.
 *
 * No inventa nada: o saluda, o da el autor, el título o un resumen armado con las palabras más
 * repetidas (intencion), o busca en el libro los pasajes más parecidos a la pregunta y los cita
 * con su capítulo (pasajesPara). En un libro largo, en vez de citar el pasaje tal cual, lo dice
 * con otras palabras con reglas y tablas (Parafraseador, que descarta lo que no salga del pasaje).
 * Si nada pasa el umbral, lo dice.
 *
 * @phpstan-import-type Pasaje from Libro
 * @phpstan-type Cita array{capitulo:string, texto:string, puntaje:float}
 */
final class Conversador
{
    /** Puntaje coseno mínimo para citar un pasaje. Con menos, el libro «no habla de eso». */
    public const UMBRAL = 0.10;

    /** Cuántos pasajes se citan como mucho en una respuesta. */
    public const MAX_CITAS = 2;

    /** En la búsqueda en dos pasos: cuántos pasajes de los mejores votan por su capítulo. */
    public const PASAJES_PARA_CAPITULO = 5;

    /** Índice de los pasajes; en un libro largo, con el título del capítulo sumado a cada uno. */
    private Indice $indice;

    /** Solo en la búsqueda en dos pasos: índice del texto de los pasajes, sin el título. */
    private ?Indice $indiceTexto = null;

    /** @var list<Pasaje> lo que se busca: párrafos o ventanas de oraciones */
    private array $unidades;

    private AjustesDeBusqueda $ajustes;

    /** Solo en un libro largo: dice con otras palabras el mejor pasaje en vez de citarlo tal cual. */
    private ?Parafraseador $parafrasea;

    /** Parafraseador::MODERNO u ORIGINAL; cambia con «/original» y «/moderno» o con estilo(). */
    private string $estilo = Parafraseador::MODERNO;

    /** @var list<string> las palabras más repetidas del libro */
    private array $temas;

    /** El idioma del libro: con él se normaliza y se busca. */
    private Idioma $idioma;

    /** La última pregunta y su idioma, para no detectarlo dos veces en el mismo turno. */
    private string $ultimaPregunta = "\0";
    private Idioma $idiomaUltimaPregunta;

    public function __construct(
        private readonly Libro $libro,
        private readonly ?Sinonimos $sinonimos = null,
        ?AjustesDeBusqueda $ajustes = null,
        ?Modernizador $modernizador = null,
        ?Parafraseador $parafrasea = null,
        ?CacheDeTerminos $cache = null,
    ) {
        $this->idioma = Idioma::cargar($libro->idioma);
        $this->idiomaUltimaPregunta = $this->idioma;
        $this->ajustes = $ajustes ?? AjustesDeBusqueda::paraLibro($libro);
        $this->unidades = $this->ajustes->ventana > 0
            ? Ventanas::partir($libro->pasajes, $this->ajustes->ventana, $this->ajustes->solape, $this->ajustes->corto)
            : $libro->pasajes;

        $preparado = $this->prepararTerminos($cache);
        $terminosTexto = $preparado['texto'];
        $terminosIndice = $preparado['indice'];
        $this->temas = $preparado['temas'];
        $this->indice = new Indice($terminosIndice);
        if ($this->ajustes->dosPasos) {
            $this->indiceTexto = new Indice($terminosTexto);
        }
        // En un libro largo, en vez de citar el pasaje entero se presenta la oración que responde. La tabla de modernización
        // (<libro>.modernizar.json) es opcional y solo vale para español antiguo.
        $this->parafrasea = $parafrasea ?? ($this->ajustes->dosPasos
            ? new Parafraseador($this->idioma, $this->indiceTexto?->pesos() ?? [], $this->idioma->codigo === 'es' ? $modernizador : null)
            : null);
    }

    /**
     * Lo que más cuesta de armar en un libro largo (llevar a términos cada oración, y contar las palabras para los temas) y no
     * cambia mientras no cambien el texto ni el código que lo normaliza: con $cache se guarda y la siguiente vez se lee.
     *
     * @return array{temas:list<string>, texto:list<list<string>>, indice:list<list<string>>}
     */
    private function prepararTerminos(?CacheDeTerminos $cache): array
    {
        $clave = $cache !== null && count($this->unidades) >= CacheDeTerminos::MIN_UNIDADES
            ? $cache->clave($this->idioma, $this->ajustes, $this->unidades)
            : null;
        if ($cache !== null && $clave !== null) {
            $guardado = $cache->leer($clave, count($this->unidades));
            if ($guardado !== null) {
                return $guardado;
            }
        }
        $libro = $this->libro;
        $cuenta = [];
        $escritas = [];
        foreach ($libro->pasajes as $pasaje) {
            // Para mostrar los temas se cuenta la palabra tal como está escrita, no su raíz.
            foreach ($this->idioma->formas($pasaje['texto']) as [$palabra, $escrita]) {
                // En chino y japonés, los pares de caracteres (los de uno solo no dicen nada).
                if ($this->idioma->escritura === 'cjk' && mb_strlen($palabra) < 2) {
                    continue;
                }
                $cuenta[$palabra] = ($cuenta[$palabra] ?? 0) + 1;
                $escritas[$palabra][$escrita] = ($escritas[$palabra][$escrita] ?? 0) + 1;
            }
        }

        $terminosTexto = $terminosIndice = [];
        foreach ($this->unidades as $unidad) {
            $t = $this->idioma->terminos($unidad['texto']);
            $terminosTexto[] = $t;
            $terminosIndice[] = $this->ajustes->titulo
                ? array_merge($t, $this->idioma->terminos((string) preg_replace('/^[^:：]*[:：]\s*/u', '', $unidad['capitulo'])))
                : $t;
        }

        $pares = [];
        foreach ($cuenta as $t => $c) {
            $pares[] = ['termino' => (string) $t, 'veces' => $c];
        }
        usort($pares, static fn (array $a, array $b): int => ($b['veces'] <=> $a['veces'])
            ?: strcmp($a['termino'], $b['termino']));
        $temas = array_map(static function (array $p) use ($escritas): string {
            // Se muestra la forma escrita más usada (a igual uso, la primera por orden alfabético).
            $formas = $escritas[$p['termino']];
            uksort($formas, static fn (string $a, string $b): int => ($formas[$b] <=> $formas[$a]) ?: strcmp($a, $b));
            return (string) array_key_first($formas);
        }, array_slice($pares, 0, 5));
        $preparado = ['temas' => $temas, 'texto' => $terminosTexto, 'indice' => $terminosIndice];
        if ($cache !== null && $clave !== null) {
            $cache->guardar($clave, $preparado);
        }
        return $preparado;
    }

    public function libro(): Libro
    {
        return $this->libro;
    }

    /** Si este libro se responde presentando la oración que responde (los libros largos), y no solo citándolo. */
    public function parafrasea(): bool
    {
        return $this->parafrasea !== null;
    }

    /** Si este libro tiene los estilos «moderno» y «original» (los que traen una tabla de modernización). */
    public function tieneEstilos(): bool
    {
        return $this->parafrasea?->tieneEstilos() ?? false;
    }

    public function estilo(): string
    {
        return $this->estilo;
    }

    public function conEstilo(string $estilo): void
    {
        if (!Parafraseador::esEstilo($estilo)) {
            throw new \InvalidArgumentException("Estilo desconocido: $estilo");
        }
        $this->estilo = $estilo;
    }

    public function responder(string $pregunta): string
    {
        return $this->intencion($pregunta) ?? $this->citar($pregunta);
    }

    /**
     * La respuesta si la pregunta es de las que se contestan con reglas (vacía, saludo, ayuda,
     * autor, título o resumen), en el idioma del libro; null si hay que buscar en el contenido.
     */
    public function intencion(string $pregunta): ?string
    {
        $i = $this->idioma;
        if (trim($pregunta) === '') {
            return $i->mensaje('vacia');
        }
        if (preg_match('/^\/(original|moderno)$/i', trim($pregunta), $m) === 1) {
            if (!$this->tieneEstilos()) {
                return $i->mensaje('estilo.no-disponible');
            }
            $this->estilo = strtolower($m[1]);
            return $i->mensaje('estilo.' . $this->estilo);
        }
        // Se entiende en el idioma del libro; si no, en el de la pregunta y, si no, en cualquiera de los 9
        // («hola» a un libro en inglés es un saludo) y se responde en el idioma en que se entendió.
        foreach ($this->idiomasParaEntender($pregunta) as $idioma) {
            $clave = $idioma->intencion($pregunta);
            if ($clave !== null) {
                return $this->contestar($idioma, $clave);
            }
        }
        return null;
    }

    /** La respuesta de una pregunta de reglas («saludo», «autor»…), en el idioma $i. */
    private function contestar(Idioma $i, string $clave): string
    {
        $datos = $this->datosDelLibro();
        return match ($clave) {
            'saludo' => $i->mensaje('saludo', $datos),
            'ayuda' => $i->mensaje('ayuda', $datos),
            'autor' => $i->mensaje('autor', $datos),
            'titulo' => $this->libro->obras === []
                ? $i->mensaje('titulo', $datos)
                : $i->mensaje('coleccion.titulo', ['titulo' => $datos['titulo'], 'obras' => $this->lista($this->libro->obras, $i)]),
            default => $this->resumen($i),
        };
    }

    /**
     * El idioma del libro, el de la pregunta (si se reconoce y es otro) y los demás, en ese orden.
     *
     * @return list<Idioma>
     */
    private function idiomasParaEntender(string $pregunta): array
    {
        $orden = [$this->idioma];
        $de = $this->idiomaDeLaPregunta($pregunta);
        if ($de->codigo !== $this->idioma->codigo) {
            $orden[] = $de;
        }
        foreach (Idioma::todos() as $idioma) {
            if (!in_array($idioma, $orden, true)) {
                $orden[] = $idioma;
            }
        }
        return $orden;
    }

    /** El idioma en que parece estar escrita la pregunta; el del libro si no se reconoce, o si es dudoso. */
    private function idiomaDeLaPregunta(string $pregunta): Idioma
    {
        if ($this->ultimaPregunta !== $pregunta) {
            $detectado = DetectorDeIdioma::detectar($pregunta, $this->idioma);
            $this->idiomaUltimaPregunta = $detectado->codigo === Idioma::GENERICO ? $this->idioma : $detectado;
            $this->ultimaPregunta = $pregunta;
        }
        return $this->idiomaUltimaPregunta;
    }

    /**
     * Los pasajes del libro que más se parecen a la pregunta (con sus sinónimos), del más
     * parecido al menos, y solo los que pasan el umbral.
     *
     * @return list<Cita>
     */
    public function pasajesPara(string $pregunta, int $max = self::MAX_CITAS): array
    {
        $terminos = $this->terminosParaBuscar($pregunta);
        if ($this->indiceTexto !== null) {
            return $this->enDosPasos($terminos, $max);
        }
        $pasajes = [];
        foreach ($this->indice->buscar($terminos, $max) as $r) {
            if ($r['puntaje'] < self::UMBRAL) {
                continue;
            }
            $pasajes[] = $this->resultado($r['pasaje'], $r['puntaje']);
        }
        return $pasajes;
    }

    /**
     * Búsqueda en dos pasos para un libro largo: (1) los capítulos con más puntaje entre los 5
     * mejores pasajes (con el título sumado); (2) en cada uno de los $max primeros, el pasaje que
     * más se parece a la pregunta por su texto solo. Los títulos de capítulo suelen resumirlo,
     * así que sirven para elegirlo, pero no para elegir una frase dentro de él.
     *
     * @param list<string> $terminos
     * @return list<Cita>
     */
    private function enDosPasos(array $terminos, int $max): array
    {
        $mejores = $this->indice->buscar($terminos, self::PASAJES_PARA_CAPITULO);
        if ($mejores === [] || $mejores[0]['puntaje'] < self::UMBRAL) {
            return [];
        }
        $porCapitulo = [];
        foreach ($mejores as $r) {
            $capitulo = $this->unidades[$r['pasaje']]['capitulo'];
            $porCapitulo[$capitulo] = ($porCapitulo[$capitulo] ?? 0.0) + $r['puntaje'];
        }
        arsort($porCapitulo);

        $porTexto = $this->indiceTexto?->buscar($terminos, count($this->unidades)) ?? [];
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

    /**
     * Los términos con que se busca una pregunta: los suyos en el idioma del libro, los que el diccionario de equivalencias
     * da si está en otro idioma, y los sinónimos de unos y otros.
     *
     * @return list<string>
     */
    public function terminosParaBuscar(string $pregunta): array
    {
        // Las palabras de la pregunta tal como las lee el idioma del libro (sirven para los nombres propios) y, si la
        // pregunta puede estar en otro idioma, lo que el diccionario de equivalencias dice de las suyas.
        $terminos = $this->idioma->terminos($pregunta);
        foreach (DetectorDeIdioma::candidatas($pregunta, $this->idioma) as $de) {
            foreach (Equivalencias::estandar()->traducir($de->terminos($pregunta), $de->codigo, $this->idioma->codigo) as $t) {
                if (!in_array($t, $terminos, true)) {
                    $terminos[] = $t;
                }
            }
        }
        return $this->sinonimos !== null ? $this->sinonimos->expandir($terminos) : $terminos;
    }

    /** Cuántos términos de búsqueda tiene una pregunta (una muy corta se completa con la anterior: ver Dialogo). */
    public function cantidadDeTerminos(string $pregunta): int
    {
        return count($this->idioma->terminos($pregunta));
    }

    /** El mensaje de «no encuentro eso», que también usan el modo con IA y la web. */
    public function noEncuentro(string $pregunta = ''): string
    {
        $i = $pregunta === '' ? $this->idioma : $this->idiomaDeLaPregunta($pregunta);
        return $i->mensaje('no-encuentro', ['titulo' => $this->libro->titulo]);
    }

    private function resumen(Idioma $i): string
    {
        $temas = $this->temas === [] ? $i->mensaje('resumen.sin-temas') : implode($i->coma(), $this->temas);
        if ($this->libro->obras !== []) {
            return $i->mensaje('coleccion.resumen', $this->datosDelLibro() + [
                'n' => (string) count($this->libro->obras), 'obras' => $this->lista($this->libro->obras, $i), 'temas' => $temas,
            ]);
        }
        $primero = $this->libro->pasajes[0]['texto'] ?? '';
        $inicio = $primero === '' ? '' : $i->mensaje('resumen.inicio', ['texto' => self::extracto($primero, 300)]);
        return $i->mensaje('resumen', $this->datosDelLibro() + ['temas' => $temas, 'inicio' => $inicio]);
    }

    /** @return array{titulo:string, autor:string} lo que los mensajes dicen del libro */
    private function datosDelLibro(): array
    {
        return ['titulo' => $this->libro->titulo, 'autor' => $this->libro->autor];
    }

    private function citar(string $pregunta): string
    {
        $pasajes = $this->pasajesPara($pregunta);
        if ($pasajes === []) {
            return $this->noEncuentro($pregunta);
        }
        if ($this->parafrasea !== null) {
            $iq = $this->idiomaDeLaPregunta($pregunta);
            $r = $this->parafrasea->responder($this->terminosParaBuscar($pregunta), $pregunta, $pasajes[0]['capitulo'], $pasajes[0]['texto'], $this->estilo, $iq);
            $lineas = [$r['texto']];
            if (isset($pasajes[1])) {
                $lineas[] = $iq->mensaje('tambien') . ' [' . $pasajes[1]['capitulo'] . '] ' . $this->idioma->citar(self::extracto($pasajes[1]['texto']));
            }
            return implode("\n\n", $lineas);
        }

        $lineas = [$this->idiomaDeLaPregunta($pregunta)->mensaje('cita.cabecera')];
        foreach ($pasajes as $pasaje) {
            $lineas[] = '— [' . $pasaje['capitulo'] . '] «' . self::extracto($pasaje['texto']) . '»';
        }
        return implode("\n\n", $lineas);
    }

    /**
     * «A», «A y B», «A, B y C» con cada título entre las comillas del idioma $i, y «y» en ese idioma.
     *
     * @param list<string> $titulos
     */
    private function lista(array $titulos, Idioma $i): string
    {
        $citados = array_map($i->citar(...), $titulos);
        if (count($citados) <= 1) {
            return implode('', $citados);
        }
        $cjk = $i->escritura === 'cjk';
        $y = $cjk ? $i->mensaje('y') : ' ' . $i->mensaje('y') . ' ';
        return implode($i->coma(), array_slice($citados, 0, -1)) . $y . $citados[count($citados) - 1];
    }

    /** Corta un texto en el último espacio antes de $max caracteres y agrega «…». */
    public static function extracto(string $texto, int $max = 350): string
    {
        if (mb_strlen($texto) <= $max) {
            return $texto;
        }
        $corte = mb_substr($texto, 0, $max);
        $espacio = mb_strrpos($corte, ' ');
        if ($espacio !== false && $espacio > $max * 0.6) {
            $corte = mb_substr($corte, 0, $espacio);
        }
        return rtrim($corte, ' ,;:') . '…';
    }
}
