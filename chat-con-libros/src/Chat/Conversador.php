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

    /** Escribe la respuesta con los pasajes encontrados. */
    private RedactorDeCitas $redactor;

    /** De una pregunta a los términos con que se busca. */
    private TerminosDeLaPregunta $terminos;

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
        $this->terminos = new TerminosDeLaPregunta($this->idioma, $sinonimos ?? new Sinonimos($this->idioma));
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
        $this->redactor = new RedactorDeCitas($this->idioma, $this->parafrasea);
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
        $idioma = $this->idioma;
        if (Lineas::recortar($pregunta) === '') {
            return $idioma->mensaje('vacia');
        }
        $estilo = self::ordenDeEstilo($pregunta);
        if ($estilo !== null) {
            if (!$this->tieneEstilos()) {
                return $idioma->mensaje('estilo.no-disponible');
            }
            $this->estilo = $estilo;
            return $idioma->mensaje("estilo.$estilo");
        }
        return $this->reglas->intencion($pregunta, $this->idiomaDeLaPregunta($pregunta));
    }

    /** «original» o «moderno» si lo escrito es la orden «/original» o «/moderno»; null si no. */
    private static function ordenDeEstilo(string $pregunta): ?string
    {
        return preg_match('/^\/(original|moderno)$/i', Lineas::recortar($pregunta), $m) === 1 ? strtolower($m[1]) : null;
    }

    /**
     * Si una pregunta habla de algo del libro: no lo hacen «hola», «¿quién lo escribió?», «¿por qué?» ni «/original» (que aquí no
     * cambia el estilo: se puede preguntar por un turno viejo). Es la que completa a la que la sigue.
     */
    public function tieneTema(string $pregunta): bool
    {
        return $this->cantidadDeTerminos($pregunta) > 0
            && self::ordenDeEstilo($pregunta) === null
            && $this->reglas->intencion($pregunta, $this->idiomaDeLaPregunta($pregunta)) === null;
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
     * solo las dice de paso. Se miran solo las palabras propias de la pregunta: cada una cuenta como conocida si el libro tiene ella o algún sinónimo suyo, y una
     * pregunta en otro idioma no se juzga por las palabras que el libro no puede tener.
     */
    private function ignoraLoQueSePregunta(string $pregunta): bool
    {
        if ($this->terminos->hayQueTraducir($pregunta)) {
            return false;
        }
        $palabras = $this->terminos->palabras($pregunta);
        $conocidas = $this->indice->fraccionConocida($palabras);
        return $conocidas < self::MIN_CONOCIDOS
            || ($conocidas <= 0.5 && $this->indice->presenciaMaxima($palabras) < self::MIN_PRESENCIA);
    }

    /**
     * Los términos con que se busca una pregunta (ver TerminosDeLaPregunta::todos).
     *
     * @return list<string>
     */
    public function terminosParaBuscar(string $pregunta): array
    {
        return $this->terminos->todos($pregunta);
    }

    /**
     * Los mismos términos, agrupados por idea (ver TerminosDeLaPregunta::ideas).
     *
     * @return list<list<string>>
     */
    public function ideasParaBuscar(string $pregunta): array
    {
        return $this->terminos->ideas($pregunta);
    }

    /** Cuántos términos de búsqueda tiene una pregunta (ver también Seguimiento::esCorta). */
    public function cantidadDeTerminos(string $pregunta): int
    {
        return $this->terminos->cuantos($pregunta);
    }

    /** El mensaje de «no encuentro eso», que también usan el modo con IA y la web. */
    public function noEncuentro(string $pregunta = ''): string
    {
        $idioma = $pregunta === '' ? $this->idioma : $this->idiomaDeLaPregunta($pregunta);
        return $idioma->mensaje('no-encuentro', ['titulo' => $this->libro->titulo]);
    }

    /** El aviso de que la IA falló y se responde con la búsqueda normal, en el idioma de la pregunta. */
    public function avisoDeFalloIa(string $pregunta, string $motivo): string
    {
        return $this->idiomaDeLaPregunta($pregunta)->mensaje('error.ia-fallo', ['motivo' => $motivo]);
    }

    /**
     * Lo que dice el libro sobre una pregunta, sin mirar si es un saludo u otra de las que se contestan con reglas.
     *
     * @param string $anterior la pregunta de antes, o vacío: si esta la sigue («¿Y la hermana?»), se buscan juntas (ver Seguimiento)
     */
    public function citar(string $pregunta, string $anterior = ''): string
    {
        $pasajes = $anterior === '' ? [] : (new Seguimiento($this))->pasajes($pregunta, $anterior);
        $terminos = $this->terminosParaBuscar($pregunta);
        if ($pasajes === []) {
            $pasajes = $this->pasajesPara($pregunta);
        } elseif ($terminos === []) {
            $terminos = $this->terminosParaBuscar($anterior); // «¿Por qué?» no trae con qué elegir la oración
        }
        return $pasajes === [] ? $this->noEncuentro($pregunta) : $this->presentar($pasajes, $terminos, $pregunta);
    }

    /**
     * La respuesta con unos pasajes ya encontrados, en el idioma de la pregunta.
     *
     * @param non-empty-list<Cita> $pasajes del mejor al peor
     * @param list<string> $terminos con los que se elige la oración, en un libro largo
     */
    public function presentar(array $pasajes, array $terminos, string $pregunta): string
    {
        return $this->redactor->redactar($pasajes, $terminos, $pregunta, $this->idiomaDeLaPregunta($pregunta), $this->estilo);
    }

    /** Corta un texto en el último espacio antes de $max caracteres y agrega «…». */
    public static function extracto(string $texto, int $max = 350): string
    {
        return RedactorDeCitas::extracto($texto, $max);
    }
}
