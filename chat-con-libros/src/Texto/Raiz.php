<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/**
 * Raíz muy simple de una palabra, con las reglas del perfil del idioma: quita el plural y, después, una terminación de
 * la lista (ver el encabezado de los perfiles) si queda una raíz de raiz-minima letras o más. No es un lematizador: junta
 * las formas comunes, no todas.
 */
final class Raiz
{
    /**
     * @param list<array{string,int}> $plural terminación del plural y desde cuántas letras se quita
     * @param list<array{string,string}> $sufijos terminación y por qué se cambia, de la más larga a la más corta
     */
    private function __construct(
        private readonly array $plural,
        private readonly array $sufijos,
        private readonly int $raizMinima,
        private readonly bool $dobleConsonante,
    ) {
    }

    /** @param array<string,string> $datos clave → valor del perfil del idioma */
    public static function desdePerfil(array $datos, int $raizMinima, bool $dobleConsonante): self
    {
        $plural = [];
        foreach (self::lista($datos['plural'] ?? '') as $par) {
            [$sufijo, $desde] = explode(':', $par, 2);
            $plural[] = [$sufijo, (int) $desde];
        }
        $sufijos = [];
        foreach (self::lista($datos['sufijos'] ?? '') as $s) {
            $corte = strpos($s, '>');
            $sufijos[] = $corte === false ? [$s, ''] : [substr($s, 0, $corte), substr($s, $corte + 1)];
        }
        // De la terminación más larga a la más corta (estable: a igual largo, el orden del archivo).
        usort($sufijos, static fn (array $a, array $b): int => mb_strlen($b[0]) <=> mb_strlen($a[0]));
        return new self($plural, $sufijos, $raizMinima, $dobleConsonante);
    }

    public function de(string $palabra): string
    {
        $p = $palabra;
        foreach ($this->plural as [$sufijo, $desde]) {
            if (mb_strlen($p) > $desde && str_ends_with($p, $sufijo)) {
                $p = substr($p, 0, -strlen($sufijo));
                break;
            }
        }
        foreach ($this->sufijos as [$sufijo, $por]) {
            if (str_ends_with($p, $sufijo) && mb_strlen($p) - mb_strlen($sufijo) >= $this->raizMinima) {
                $raiz = substr($p, 0, -strlen($sufijo)) . $por;
                return $this->dobleConsonante ? self::sinConsonanteDoble($raiz) : $raiz;
            }
        }
        return $p;
    }

    /** @return list<string> */
    private static function lista(string $valor): array
    {
        return $valor === '' ? [] : explode('|', $valor);
    }

    /** «stopp» → «stop», pero «ball» y «pass» se quedan como están (ll, ss y zz son normales). */
    private static function sinConsonanteDoble(string $raiz): string
    {
        $n = strlen($raiz);
        if ($n >= 2 && $raiz[$n - 1] === $raiz[$n - 2] && preg_match('/^[b-df-hj-km-np-tv-z]$/', $raiz[$n - 1]) === 1
            && !in_array($raiz[$n - 1], ['l', 's', 'z'], true)) {
            return substr($raiz, 0, -1);
        }
        return $raiz;
    }
}
