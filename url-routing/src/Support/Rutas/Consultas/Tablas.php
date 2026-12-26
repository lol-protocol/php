<?php

declare(strict_types=1);

namespace App\Support\Rutas\Consultas;

use App\Routing\{Palabras, Tipos};

/**
 * What the route tables say: the length of a type, the code of an action and which pages are not indexed.
 *
 * Part of App\Support\Rutas\Router (its constants and state): it only holds the methods.
 */
trait Tablas
{
    public function largoDelTipo(string $type): int|null
    {
        return Tipos::largo($this->config, $type);
    }

    /** The digit after the id that a type's action has in the routes config; null when there is none (see Tipos). */
    public function codigoDeAccion(string $type, string $method): int|null
    {
        return Tipos::codigoDeAccion($this->config, $type, $method);
    }

    /** Reverse of largoDelTipo(): the type a digit count selects, if any. */
    public function tipoPorLargo(int $length): string|null
    {
        return Tipos::paraLargo($this->config, $length);
    }

    /** The type of a numeric id (its digit count selects it); null when it is not all digits or no type has that length. */
    public function tipoDeId(string $id): string|null
    {
        return ctype_digit($id) ? $this->tipoPorLargo(strlen($id)) : null;
    }

    /**
     * Whether this request is for a page that must stay out of search results: a functional one (the account,
     * search, the cart...) or one that names people (see Tipos::noindex()). robots.txt only keeps crawlers from
     * walking a path, it does not stop a search engine from listing a URL that someone links to.
     */
    public function noindex(): bool
    {
        return Tipos::noindex($this->config, $this->segments);
    }

    /** Whether the pages of the type with ids of $length digits stay out of search results, and so of the sitemap. */
    public function noindexDeLargo(int $length): bool
    {
        return ($this->config['by_length'][$length]['noindex'] ?? false) === true;
    }

    /**
     * The words this site routes itself, which RegistroDeUrls can keep as they are (see Palabras).
     *
     * @return list<string>
     */
    public function palabras(): array
    {
        return $this->palabras ??= Palabras::de($this->config);
    }
}
