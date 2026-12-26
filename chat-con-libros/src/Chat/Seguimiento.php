<?php
declare(strict_types=1);

namespace ChatLibros\Chat;

use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Intenciones;

/**
 * Las preguntas que siguen a otra («¿Y la hermana?», «¿Por qué?»): cuándo lo son y qué se busca con las dos juntas.
 * Java hace lo mismo (Seguimiento.java); pruebas/datos/vectores-seguimiento.tsv lo comprueba.
 *
 * @phpstan-import-type Cita from \ChatLibros\Busqueda\BuscadorDePasajes
 */
final class Seguimiento
{
    /** Con menos términos que estos una pregunta es corta (en chino y japonés se cuentan caracteres y pares). */
    private const TERMINOS = 3;
    private const TERMINOS_CJK = 9;

    /** Entre cuántos pasajes de las dos preguntas juntas se buscan los que hablan de lo nuevo. */
    private const CANDIDATOS = 10;

    public function __construct(private readonly Conversador $conversador)
    {
    }

    /** Si una pregunta tiene tan pocas palabras que sola puede no alcanzar para encontrar nada. */
    public function esCorta(string $pregunta): bool
    {
        return $this->cuantos($pregunta) < ($this->idiomaDe($pregunta)->esCjk() ? self::TERMINOS_CJK : self::TERMINOS);
    }

    /**
     * Si una pregunta corta sigue a la anterior: empieza como tal, en cualquier idioma, o no dice nada por sí sola («¿Por qué?»).
     * «¿Quién es Lucía?» no la necesita, y buscarla con la anterior la estropearía.
     */
    public function sigue(string $pregunta): bool
    {
        if (!$this->esCorta($pregunta)) {
            return false;
        }
        foreach (Idioma::todos() as $idioma) {
            if (Intenciones::sigueLaAnterior($idioma, Intenciones::sinSaludo($idioma, $pregunta))) {
                return true;
            }
        }
        return $this->cuantos($pregunta) === 0 && preg_match('/[?？]/u', $pregunta) === 1;
    }

    /**
     * Los pasajes que responden a una pregunta que sigue a otra. Se buscan con las dos juntas, y solo valen los que hablan de
     * lo nuevo: si no, «¿Y los dragones?» repetiría la respuesta anterior.
     *
     * @return list<Cita> ninguno si no sigue a la anterior o no hay nada: entonces se busca la pregunta sola
     */
    public function pasajes(string $pregunta, string $anterior): array
    {
        if (!$this->sigue($pregunta)) {
            return [];
        }
        $pasajes = $this->conversador->pasajesPara(self::juntas($anterior, $pregunta), self::CANDIDATOS);
        $nuevos = $this->loNuevo($pregunta);
        if ($nuevos !== []) {
            $idioma = $this->conversador->libro()->perfil();
            $pasajes = array_filter($pasajes, static fn (array $p): bool => array_intersect($nuevos, $idioma->terminos($p['texto'])) !== []);
        }
        return array_slice(array_values($pasajes), 0, Conversador::MAX_CITAS);
    }

    /** Las dos preguntas en una, para buscar. */
    public static function juntas(string $anterior, string $pregunta): string
    {
        return "$anterior $pregunta";
    }

    /** @return list<string> los términos de la pregunta, sin el «allora» o el «entonces» con que empieza; en chino y japonés, si hay pares, sin los caracteres sueltos, que están en todas partes */
    private function loNuevo(string $pregunta): array
    {
        $idioma = $this->idiomaDe($pregunta);
        $terminos = $this->conversador->terminosParaBuscar(Intenciones::sinSeguimiento($idioma, Intenciones::sinSaludo($idioma, $pregunta)));
        $pares = $this->conversador->libro()->perfil()->esCjk()
            ? array_values(array_filter($terminos, static fn (string $t): bool => mb_strlen($t) >= 2))
            : [];
        return $pares !== [] ? $pares : $terminos;
    }

    private function cuantos(string $pregunta): int
    {
        $idioma = $this->idiomaDe($pregunta);
        return count($idioma->terminos(Intenciones::loQueSeBusca($idioma, $pregunta)));
    }

    private function idiomaDe(string $pregunta): Idioma
    {
        return DetectorDeIdioma::deLaPregunta($pregunta, $this->conversador->libro()->perfil());
    }
}
