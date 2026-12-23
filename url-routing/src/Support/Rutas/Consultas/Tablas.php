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
    public function typeLength(string $type): int|null
    {
        return Tipos::largo($this->config, $type);
    }

    /** The digit after the id that a type's action has in the routes config; null when there is none (see Tipos). */
    public function actionCode(string $type, string $method): int|null
    {
        return Tipos::codigoDeAccion($this->config, $type, $method);
    }

    /** Reverse of typeLength(): the type a digit count selects, if any. */
    public function typeForLength(int $length): string|null
    {
        return Tipos::paraLargo($this->config, $length);
    }

    /** The type of a numeric id (its digit count selects it); null when it is not all digits or no type has that length. */
    public function typeForId(string $id): string|null
    {
        return ctype_digit($id) ? $this->typeForLength(strlen($id)) : null;
    }

    /**
     * Whether this request is for a functional page (the account, search, the cart...) that must stay out
     * of search results: its `reserved` entry says `noindex`. robots.txt only keeps crawlers from walking
     * those paths, it does not stop a search engine from listing a URL that someone links to.
     */
    public function noindex(): bool
    {
        return ($this->config['reserved'][$this->segments[0] ?? '']['noindex'] ?? false) === true;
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
