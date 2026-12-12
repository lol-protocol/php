<?php

declare(strict_types=1);

namespace App\Controllers\Concerns;


/** Reading a search /b/{digitos}/[{texto}/][{pagina}/], from its path or from the search form. */
trait ConBusqueda
{
    /**
     * A search, from /b/{digitos}/[{texto}/][{pagina}/] (params['ruta'], the
     * segments after "b"): [digitos, texto, pagina], or null when the path
     * isn't one. Two segments are a page when the second is all digits, a
     * text otherwise; three are always text and page (see busqueda()).
     *
     * @return array{int, string, int}|null
     * @param list<string> $ruta
     */
    protected function busquedaPedida(array $ruta): ?array
    {
        $digitos = $ruta[0] ?? '';
        [$texto, $pagina] = match (count($ruta)) {
            1 => ['', '1'],
            2 => ctype_digit($ruta[1]) ? ['', $ruta[1]] : [rawurldecode($ruta[1]), '1'],
            3 => [rawurldecode($ruta[1]), $ruta[2]],
            default => [null, ''],
        };

        $ancho = self::entero($digitos, 2);
        $numero = self::entero($pagina, 6);
        if ($ancho === null || $texto === null || !mb_check_encoding($texto, 'UTF-8') || $numero === null || $numero < 1) {
            return null;
        }

        return [$ancho, mb_substr($texto, 0, 255), $numero];
    }

    /**
     * $valor as an int when it is nothing but 1 to $maxDigitos digits, else null: the one check behind the
     * digit width (2 digits at most) and the page number (6) of a search, in its path and in its form.
     */
    private static function entero(mixed $valor, int $maxDigitos): ?int
    {
        return is_string($valor) && ctype_digit($valor) && strlen($valor) <= $maxDigitos ? (int)$valor : null;
    }

    /**
     * The search box is a plain GET form, so it can only send /?t=&q=&p=:
     * that becomes a 301 to its /b/ URL. Null when there is no t; a 400 when
     * t isn't a digit width.
     */
    protected function busquedaDeFormulario(): ?string
    {
        if (!isset($_GET['t'])) {
            return null;
        }
        $t = self::entero($_GET['t'], 2);
        if ($t === null) {
            return $this->handleBadRequest('Tipo de listado inválido');
        }

        $q = is_string($_GET['q'] ?? null) ? mb_substr($_GET['q'], 0, 255) : '';
        $p = max(1, self::entero($_GET['p'] ?? null, 6) ?? 1);
        if (!mb_check_encoding($q, 'UTF-8')) {
            return $this->handleBadRequest('Texto inválido');
        }

        return $this->redirect(busqueda($t, $q, $p), 301);
    }

    /** A 301 to the canonical spelling of this search, when the request used another one. */
    protected function busquedaNoCanonica(int $digitos, string $texto, int $pagina): ?string
    {
        $canonica = busqueda($digitos, $texto, $pagina);
        $pedida = (string)strtok($_SERVER['REQUEST_URI'] ?? '/', '?');

        return $canonica === $pedida ? null : $this->redirect($canonica, 301);
    }
}
