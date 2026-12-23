<?php

declare(strict_types=1);

namespace App\Support\Seguridad;

use App\Support\Web\ErrorPage;

/** A constant of AccessPolicy. */
interface RetiradoDeAccessPolicy
{
    /**
     * @deprecated since 2026-11-12: the 404 has the design of the site (ErrorPage::page()), and a constant cannot draw it.
     *             Kept as the bare body, which is still what ErrorPage::body(404, ErrorPage::NOT_FOUND) is.
     */
    public const CUERPO_404 = '<h1>404 - ' . ErrorPage::NOT_FOUND . '</h1>';
}
