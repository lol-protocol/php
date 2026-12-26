<?php

declare(strict_types=1);

namespace App\Support\Web\Enlaces;

use App\Support\Rutas\Router;

/**
 * The links of filtered lists, of the search and of the account.
 *
 * Part of App\Support\Web\UrlHelper (its constants and state): it only holds the methods.
 */
trait Listados
{
    /**
     * A page filtered by other entities: /1001/48213/ is the category 1001 with the atributo 48213. The filters
     * come in a fixed order (the narrower id first), so a page has one URL however its filters were added.
     *
     * @param array<string, int|string> $filtros type => id
     */
    public function filtrado(string $tipo, int|string $id, array $filtros): string
    {
        $anchos = [];
        foreach (array_keys($filtros) as $tipoFiltro) {
            $anchos[$tipoFiltro] = $this->router->largoDelTipo($tipoFiltro) ?? throw new \InvalidArgumentException("Tipo desconocido: {$tipoFiltro}");
        }
        asort($anchos);

        $url = $this->enlace($tipo, $id);
        foreach (array_keys($anchos) as $tipoFiltro) {
            $url .= ltrim($this->enlace($tipoFiltro, $filtros[$tipoFiltro]), '/');
        }

        return $url;
    }

    /**
     * /b/{digitos}/[{texto}/][{pagina}/] — the canonical search URL. The text
     * is lowercased (search ignores case) and percent-encoded with lowercase
     * hex and "." as %2e, so it is already what Router::canonica() wants and
     * the two can never bounce a request between them. A text of only digits
     * always carries its page (/b/8/2026/1/): alone it would read as a page.
     */
    public function busqueda(int $digitos, string $texto = '', int $pagina = 1): string
    {
        $url = "/b/{$digitos}/";
        $texto = trim((string)preg_replace('/\s+/u', ' ', mb_strtolower($texto)));
        if ($texto !== '') {
            $url .= str_replace('.', '%2e', strtolower(rawurlencode($texto))) . '/';
        }

        return $pagina > 1 || ($texto !== '' && ctype_digit($texto)) ? "{$url}{$pagina}/" : $url;
    }

    public function cuenta(int|string|null $codigo = null): string
    {
        $base = '/' . Router::SEGMENTO_DE_CUENTA . '/';
        return $codigo === null ? $base : "{$base}{$codigo}/";
    }
}
