<?php
declare(strict_types=1);

namespace ChatLibros\Chat;

use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Equivalencias;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Intenciones;
use ChatLibros\Texto\Sinonimos;

/**
 * De una pregunta a los términos con que se busca en el libro: sus palabras, los sinónimos y, si puede estar en otro idioma,
 * sus traducciones. Conversador decide qué se hace con ellos. Java hace lo mismo (TerminosDeLaPregunta.java).
 */
final class TerminosDeLaPregunta
{
    /** @param Idioma $idioma el del libro */
    public function __construct(private readonly Idioma $idioma, private readonly Sinonimos $sinonimos)
    {
    }

    /**
     * Las palabras de la pregunta como las lee el idioma del libro, sin saludo ni «resumen de…».
     *
     * @return list<string>
     */
    private function propios(string $pregunta): array
    {
        $pregunta = Intenciones::loQueSeBusca($this->idioma, $pregunta);
        return $this->idioma->terminos(Intenciones::loQueSeBusca(DetectorDeIdioma::deLaPregunta($pregunta, $this->idioma), $pregunta));
    }

    /** Cuántas palabras con contenido tiene una pregunta. */
    public function cuantos(string $pregunta): int
    {
        return count($this->propios($pregunta));
    }

    /** Si la pregunta puede estar en un idioma distinto al del libro. */
    public function hayQueTraducir(string $pregunta): bool
    {
        return DetectorDeIdioma::candidatas($pregunta, $this->idioma) !== [];
    }

    /**
     * Cada palabra propia de la pregunta, sin repetir, con sus sinónimos (y sin traducciones).
     *
     * @return list<list<string>>
     */
    public function palabras(string $pregunta): array
    {
        $propias = array_values(array_unique($this->propios($pregunta)));
        return array_map(fn (string $t): array => $this->sinonimos->expandir([$t]), $propias);
    }

    /**
     * Los términos con que se busca una pregunta: los suyos en el idioma del libro, los que el diccionario de equivalencias
     * da si está en otro idioma, y los sinónimos de unos y otros.
     *
     * @return list<string>
     */
    public function todos(string $pregunta): array
    {
        // Las palabras de la pregunta tal como las lee el idioma del libro (sirven para los nombres propios) y, si la
        // pregunta puede estar en otro idioma, lo que el diccionario de equivalencias dice de las suyas.
        $terminos = $this->propios($pregunta);
        foreach (array_merge(...$this->traducciones($pregunta)) as $t) {
            if (!in_array($t, $terminos, true)) {
                $terminos[] = $t;
            }
        }
        return $this->sinonimos->expandir($terminos);
    }

    /**
     * Los mismos términos que todos(), agrupados por idea: cada palabra de la pregunta con sus sinónimos y, si está
     * en otro idioma, con sus traducciones. Un término va solo en la primera idea en que sale.
     *
     * @return list<list<string>>
     */
    public function ideas(string $pregunta): array
    {
        $ideas = array_chunk($this->propios($pregunta), 1);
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
            foreach ($de->terminos(Intenciones::loQueSeBusca($de, $pregunta)) as $t) {
                $traducciones[] = Equivalencias::estandar()->traducir([$t], $de->codigo, $this->idioma->codigo);
            }
        }
        return $traducciones;
    }
}
