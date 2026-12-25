<?php
declare(strict_types=1);

namespace ChatLibros\Chat;

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Busqueda\BuscadorDePasajes;
use ChatLibros\Busqueda\CacheDeTerminos;
use ChatLibros\Busqueda\Indice;
use ChatLibros\Busqueda\PreparadorDeTerminos;
use ChatLibros\Estilo\Modernizador;
use ChatLibros\Estilo\Parafraseador;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Equivalencias;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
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
 * @phpstan-type Cita array{capitulo:string, texto:string, puntaje:float}
 */
final class Conversador
{
    /** Puntaje coseno mínimo para citar un pasaje. Con menos, el libro «no habla de eso». */
    public const UMBRAL = 0.10;

    /**
     * Con menos de esta parte de las palabras de la pregunta en el vocabulario del libro, se calla aunque algún pasaje
     * pase el umbral (ver Indice::fraccionConocida y «Palabras desconocidas para callar» en docs/medicion.md).
     */
    public const MIN_CONOCIDOS = 0.4;

    /**
     * Si el libro conoce la mitad de las palabras o menos, al menos una de ellas tiene que estar en esta parte de sus pasajes
     * (ver Indice::presenciaMaxima); si no, se calla: «¿Cuál es la capital de Francia?» a una novela que dice «capital» tres
     * veces. En un libro de 500 pasajes o menos no cambia nada. Ver «Palabras dichas de paso» en docs/medicion.md.
     */
    public const MIN_PRESENCIA = 0.002;

    /** Cuántos pasajes se citan como mucho en una respuesta. */
    public const MAX_CITAS = 2;

    /** En la búsqueda en dos pasos: cuántos pasajes de los mejores votan por su capítulo. */
    public const PASAJES_PARA_CAPITULO = 5;

    /** Índice de los pasajes; en un libro largo, con el título del capítulo sumado a cada uno. */
    private Indice $indice;

    /** Busca en los índices los pasajes que se citan. */
    private BuscadorDePasajes $buscador;

    /** Las respuestas que no buscan en el libro: saludo, ayuda, autor, título y resumen. */
    private RespuestasDeReglas $reglas;

    /** Solo en un libro largo: dice con otras palabras el mejor pasaje en vez de citarlo tal cual. */
    private ?Parafraseador $parafrasea;

    /** Parafraseador::MODERNO u ORIGINAL; cambia con «/original» y «/moderno» o con estilo(). */
    private string $estilo = Parafraseador::MODERNO;

    /** El idioma del libro: con él se normaliza y se busca. */
    private Idioma $idioma;

    /** Los sinónimos con que se amplía la pregunta; sin ninguno, vacíos. */
    private Sinonimos $sinonimos;

    /** La última pregunta y su idioma, para no detectarlo dos veces en el mismo turno. */
    private string $ultimaPregunta = "\0";
    private Idioma $idiomaUltimaPregunta;

    public function __construct(
        private readonly Libro $libro,
        ?Sinonimos $sinonimos = null,
        ?AjustesDeBusqueda $ajustes = null,
        ?Modernizador $modernizador = null,
        ?Parafraseador $parafrasea = null,
        ?CacheDeTerminos $cache = null,
    ) {
        $this->idioma = $libro->perfil();
        $this->sinonimos = $sinonimos ?? new Sinonimos($this->idioma);
        $this->idiomaUltimaPregunta = $this->idioma;
        $ajustes ??= AjustesDeBusqueda::paraLibro($libro);
        $unidades = $ajustes->ventana > 0
            ? Ventanas::partir($libro->pasajes, $ajustes->ventana, $ajustes->solape, $ajustes->corto)
            : $libro->pasajes;

        $preparado = PreparadorDeTerminos::preparar($libro, $unidades, $this->idioma, $ajustes, $cache);
        $this->reglas = new RespuestasDeReglas($libro, $preparado['temas']);
        $this->indice = $preparado['indice'];
        $indiceTexto = $preparado['texto'];
        $this->buscador = new BuscadorDePasajes(
            $this->indice,
            $indiceTexto,
            $unidades,
            self::UMBRAL,
            self::PASAJES_PARA_CAPITULO,
            $ajustes->proximidad ? BuscadorDePasajes::PESO_PROXIMIDAD : 0.0,
            $this->idioma->esCjk() ? BuscadorDePasajes::PESO_COBERTURA_CJK : BuscadorDePasajes::PESO_COBERTURA,
        );
        // En un libro largo, en vez de citar el pasaje entero se presenta la oración que responde. La tabla de modernización
        // (<libro>.modernizar.json) es opcional y solo vale para español antiguo.
        $this->parafrasea = $parafrasea ?? ($ajustes->dosPasos
            ? new Parafraseador($this->idioma, $indiceTexto, self::admiteEstilos($libro, $ajustes) ? $modernizador : null)
            : null);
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

    /** Si a un libro le sirve una tabla de modernización: solo a los que se responden con una oración (los largos) y en español. */
    public static function admiteEstilos(Libro $libro, ?AjustesDeBusqueda $ajustes = null): bool
    {
        return $libro->idioma === 'es' && ($ajustes ?? AjustesDeBusqueda::paraLibro($libro))->dosPasos;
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
        if (Lineas::recortar($pregunta) === '') {
            return $i->mensaje('vacia');
        }
        if (preg_match('/^\/(original|moderno)$/i', Lineas::recortar($pregunta), $m) === 1) {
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
                return $this->reglas->responder($idioma, $clave);
            }
        }
        return null;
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
            $this->idiomaUltimaPregunta = DetectorDeIdioma::deLaPregunta($pregunta, $this->idioma);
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
        if ($this->ignoraLoQueSePregunta($pregunta)) {
            return [];
        }
        return $this->buscador->buscar($this->ideasParaBuscar($pregunta), $max, $this->terminosParaBuscar($pregunta));
    }

    /**
     * Si el libro no conoce casi ninguna de las palabras de la pregunta, que parece estar en su idioma, o conoce la mitad y
     * solo las dice de paso. Se miran solo las
     * palabras propias de la pregunta: cada una cuenta como conocida si el libro tiene ella o algún sinónimo suyo, y una
     * pregunta en otro idioma no se juzga por las palabras que el libro no puede tener.
     */
    private function ignoraLoQueSePregunta(string $pregunta): bool
    {
        if (DetectorDeIdioma::candidatas($pregunta, $this->idioma) !== []) {
            return false;
        }
        $palabras = [];
        foreach (array_unique($this->idioma->terminos($pregunta)) as $t) {
            $palabras[] = $this->sinonimos->expandir([$t]);
        }
        $conocidas = $this->indice->fraccionConocida($palabras);
        return $conocidas < self::MIN_CONOCIDOS
            || ($conocidas <= 0.5 && $this->indice->presenciaMaxima($palabras) < self::MIN_PRESENCIA);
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
        foreach (array_merge(...$this->traducciones($pregunta)) as $t) {
            if (!in_array($t, $terminos, true)) {
                $terminos[] = $t;
            }
        }
        return $this->sinonimos->expandir($terminos);
    }

    /**
     * Los mismos términos que terminosParaBuscar, agrupados por idea: cada palabra de la pregunta con sus sinónimos y, si está
     * en otro idioma, con sus traducciones. Un término va solo en la primera idea en que sale.
     *
     * @return list<list<string>>
     */
    public function ideasParaBuscar(string $pregunta): array
    {
        $ideas = array_chunk($this->idioma->terminos($pregunta), 1);
        foreach ($this->traducciones($pregunta) as $traducida) {
            // En chino y japonés una traducción son varios pares de caracteres seguidos: hacen falta todos, no uno cualquiera.
            array_push($ideas, ...($this->idioma->esCjk() ? array_chunk($traducida, 1) : [$traducida]));
        }
        $vistos = [];
        $salida = [];
        foreach ($ideas as $idea) {
            $nuevos = [];
            foreach ($this->sinonimos->expandir($idea) as $t) {
                if (!isset($vistos[$t])) {
                    $vistos[$t] = true;
                    $nuevos[] = $t;
                }
            }
            if ($nuevos !== []) {
                $salida[] = $nuevos;
            }
        }
        return $salida;
    }

    /**
     * Si la pregunta puede estar en otro idioma, lo que el diccionario de equivalencias da para cada una de sus palabras.
     *
     * @return list<list<string>>
     */
    private function traducciones(string $pregunta): array
    {
        $traducciones = [];
        foreach (DetectorDeIdioma::candidatas($pregunta, $this->idioma) as $de) {
            foreach ($de->terminos($pregunta) as $t) {
                $traducciones[] = Equivalencias::estandar()->traducir([$t], $de->codigo, $this->idioma->codigo);
            }
        }
        return $traducciones;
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

    /** El aviso de que la IA falló y se responde con la búsqueda normal, en el idioma de la pregunta. */
    public function avisoDeFalloIa(string $pregunta, string $motivo): string
    {
        return $this->idiomaDeLaPregunta($pregunta)->mensaje('error.ia-fallo', ['motivo' => $motivo]);
    }

    /** Lo que dice el libro sobre una pregunta, sin mirar si es un saludo u otra de las que se contestan con reglas. */
    public function citar(string $pregunta): string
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
                $lineas[] = $iq->mensaje('tambien') . ' ' . $this->cita($pasajes[1]);
            }
            return implode("\n\n", $lineas);
        }

        $lineas = [$this->idiomaDeLaPregunta($pregunta)->mensaje('cita.cabecera')];
        foreach ($pasajes as $pasaje) {
            $lineas[] = '— ' . $this->cita($pasaje);
        }
        return implode("\n\n", $lineas);
    }

    /**
     * Un pasaje como se cita: el capítulo entre corchetes y su extracto entre comillas.
     *
     * @param Cita $pasaje
     */
    private function cita(array $pasaje): string
    {
        return '[' . $pasaje['capitulo'] . '] ' . $this->idioma->citarPasaje(self::extracto($pasaje['texto']));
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
