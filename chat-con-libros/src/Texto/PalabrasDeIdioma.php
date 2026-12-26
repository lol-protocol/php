<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/**
 * De un texto a las palabras y raíces de un idioma: las vacías, la raíz y, en chino y japonés, los caracteres y sus pares.
 * Recuerda lo que ya calculó, porque en un libro las palabras se repiten mucho. Se usa desde Idioma.
 */
final class PalabrasDeIdioma
{
    /** Cuántas formas escritas se recuerdan como máximo (un libro tiene unas decenas de miles distintas). */
    private const MAX_NORMALIZADAS = 200000;

    /** @var array<string,true> */
    private array $vacias = [];

    /** @var array<string,string> forma escrita → normalizada (ver formas) */
    private array $normalizadas = [];

    /** @var array<string,string> palabra normalizada → su raíz (ver raiz) */
    private array $raices = [];

    /** @var array<string,string> corrida escrita (chino o japonés) → sus términos, separados por tabuladores (ver formas) */
    private array $cjk = [];

    /** Cómo se saca la raíz de una palabra (no se usa en chino ni japonés). */
    private Raiz $raiz;

    /** Si el hiragana corta el texto en vez de ser un término (en japonés). */
    private readonly bool $cortarHiragana;

    /** @param array<string,string> $datos clave → valor del .tsv del idioma */
    public function __construct(array $datos, private readonly bool $esCjk)
    {
        foreach (Lineas::opciones($datos['vacias'] ?? '') as $v) {
            $this->vacias[$v] = true;
        }
        $this->cortarHiragana = ($datos['cortar-hiragana'] ?? '') === 'si';
        $this->raiz = Raiz::desdePerfil(
            $datos,
            (int) ($datos['raiz-minima'] ?? 3),
            ($datos['doble-consonante'] ?? '') === 'si',
        );
    }

    public function esVacia(string $palabra): bool
    {
        return isset($this->vacias[$palabra]);
    }

    /**
     * Las palabras de un texto, ya normalizadas y sin las vacías, cada una con la forma en que está escrita (ver Idioma::formas).
     *
     * @return list<array{string,string}> [palabra normalizada, forma escrita]
     */
    public function formas(string $texto): array
    {
        // Las palabras se repiten mucho: cada forma escrita se normaliza una sola vez (con tope, por si llega texto de todo tipo).
        if (count($this->normalizadas) > self::MAX_NORMALIZADAS || count($this->raices) > self::MAX_NORMALIZADAS || count($this->cjk) > self::MAX_NORMALIZADAS) {
            $this->normalizadas = $this->raices = $this->cjk = [];
        }
        preg_match_all(Idioma::PALABRA, mb_strtolower($texto, 'UTF-8'), $m);
        $formas = [];
        foreach ($m[0] as $escrita) {
            if ($this->esCjk) {
                // Las ventanas de un libro largo se solapan: la misma corrida de caracteres sale varias veces, y se parte una sola.
                // Se recuerda como una sola cadena: en arrays, los de un libro largo ocupaban decenas de MB.
                $juntos = $this->cjk[$escrita] ??= implode("\t", $this->terminosCjk(Plegado::plegar($escrita)));
                foreach ($juntos === '' ? [] : explode("\t", $juntos) as $t) {
                    $formas[] = [$t, $t];
                }
            } else {
                $corrida = $this->normalizadas[$escrita] ??= Plegado::plegar($escrita);
                if (mb_strlen($corrida) >= 2 && !isset($this->vacias[$corrida])) {
                    $formas[] = [$corrida, $escrita];
                }
            }
        }
        return $formas;
    }

    /**
     * Los términos de una corrida de letras en chino o japonés: los caracteres y pares de caracteres de lo que es CJK, y las
     * palabras de otra escritura que vengan mezcladas (de dos letras o más, y que no sean vacías).
     *
     * @return list<string>
     */
    private function terminosCjk(string $corrida): array
    {
        $terminos = [];
        foreach (Cjk::partirPorEscritura($corrida) as [$esCjk, $trozo]) {
            if ($esCjk) {
                array_push($terminos, ...Cjk::terminos($trozo, fn (string $c): bool => $this->corta($c)));
            } elseif (mb_strlen($trozo) >= 2 && !isset($this->vacias[$trozo])) {
                $terminos[] = $trozo;
            }
        }
        return $terminos;
    }

    /** La raíz de una palabra ya normalizada (ver Idioma::raiz). */
    public function raiz(string $palabra): string
    {
        return $this->esCjk ? $palabra : ($this->raices[$palabra] ??= $this->raiz->de($palabra));
    }

    /** Si el carácter (de chino o japonés) corta el texto en vez de ser un término: las vacías y, en japonés, el hiragana. */
    private function corta(string $caracter): bool
    {
        return isset($this->vacias[$caracter]) || ($this->cortarHiragana && Cjk::esHiragana(mb_ord($caracter)));
    }
}
