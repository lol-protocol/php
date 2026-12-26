<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

use ChatLibros\Rutas;

/**
 * Un diccionario pequeño de términos comunes entre idiomas (datos/estaticos/equivalencias.tsv), para preguntar en un
 * idioma distinto al del libro: «What did the letter say?» sobre un libro en español busca «carta».
 *
 * No traduce: junta lo más común (personas, lugares, objetos, naturaleza, ideas y unos pocos verbos). Una palabra
 * que no está —el nombre de un personaje, por ejemplo— no se traduce, y la pregunta la busca tal cual. Cada palabra
 * del archivo pasa por el perfil de su idioma, así que se compara por su raíz. Una entrada que da más de un término
 * («old man», «come back») sirve solo para llegar a ella, no para salir de ella. Java hace lo mismo
 * (Equivalencias.java); pruebas/datos/vectores-cruzados.tsv comprueba que den lo mismo.
 */
final class Equivalencias
{
    /** @var list<array<string,list<string>>> por concepto, por idioma: los términos de sus palabras */
    private array $destinos = [];

    /** @var array<string,array<string,list<int>>> idioma → término → los conceptos que lo tienen */
    private array $origenes = [];

    private static ?self $estandar = null;

    /** El diccionario de datos/estaticos/equivalencias.tsv. */
    public static function estandar(): self
    {
        return self::$estandar ??= self::desdeArchivo(Rutas::datoEstatico('equivalencias.tsv'));
    }

    public static function desdeArchivo(string $ruta): self
    {
        return self::desdeTexto(Normalizador::leer($ruta) ?? '');
    }

    public static function desdeTexto(string $texto): self
    {
        $diccionario = new self();
        foreach (Lineas::filas($texto) as $campos) {
            $concepto = count($diccionario->destinos);
            $diccionario->destinos[] = [];
            foreach ($campos as $campo) {
                $partes = explode(':', $campo, 2);
                if (count($partes) !== 2 || Idioma::porCodigo(trim($partes[0])) === null) {
                    continue;
                }
                $codigo = trim($partes[0]);
                $idioma = Idioma::cargar($codigo);
                foreach (explode('|', $partes[1]) as $palabra) {
                    $terminos = self::terminosDe($idioma, $palabra);
                    foreach ($terminos as $t) {
                        if (!in_array($t, $diccionario->destinos[$concepto][$codigo] ?? [], true)) {
                            $diccionario->destinos[$concepto][$codigo][] = $t;
                        }
                    }
                    if (count($terminos) === 1 && !in_array($concepto, $diccionario->origenes[$codigo][$terminos[0]] ?? [], true)) {
                        $diccionario->origenes[$codigo][$terminos[0]][] = $concepto;
                    }
                }
            }
        }
        return $diccionario;
    }

    /**
     * Los términos de una palabra del diccionario. En chino y japonés, si tiene dos o más caracteres, solo sus pares
     * de caracteres (no los caracteres sueltos, que se cuelan en todas partes).
     *
     * @return list<string>
     */
    private static function terminosDe(Idioma $idioma, string $palabra): array
    {
        $terminos = $idioma->terminos($palabra);
        return $idioma->esCjk() ? Cjk::preferirPares($terminos) : $terminos;
    }

    /** Cuántos conceptos tiene. */
    public function cantidad(): int
    {
        return count($this->destinos);
    }

    /**
     * Los términos, en el idioma $a, de los conceptos que nombran los términos de una pregunta escrita en el idioma
     * $de; sin repetir y en el orden en que aparecen en la pregunta.
     *
     * @param list<string> $terminos los de la pregunta, ya normalizados con el perfil del idioma $de
     * @return list<string>
     */
    public function traducir(array $terminos, string $de, string $a): array
    {
        $salida = [];
        foreach ($terminos as $t) {
            foreach ($this->origenes[$de][$t] ?? [] as $concepto) {
                foreach ($this->destinos[$concepto][$a] ?? [] as $traduccion) {
                    if (!in_array($traduccion, $salida, true)) {
                        $salida[] = $traduccion;
                    }
                }
            }
        }
        return $salida;
    }
}
