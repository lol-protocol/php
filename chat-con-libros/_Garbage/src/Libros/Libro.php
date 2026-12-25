<?php

declare(strict_types=1);

namespace ChatLibros\Libros;

/** Dos constantes de Libro. */
interface RetiradoDeLibro
{
    /** @deprecated desde 2026-11: el valor por defecto sale de mensaje.sin-titulo del perfil del idioma del libro. */
    public const TITULO_POR_DEFECTO = 'Libro sin título';

    /** @deprecated desde 2026-11: el valor por defecto sale de mensaje.sin-autor del perfil del idioma del libro. */
    public const AUTOR_POR_DEFECTO = 'autor desconocido';
}
