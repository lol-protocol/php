<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

/** La página y el tamaño de página que pide la query. */
final class Paginacion
{
    public const POR_PAGINA_DEFECTO = 20;

    public const POR_PAGINA_MAXIMO = 100;

    public static function pagina(): int
    {
        return max(1, Consulta::entero($_GET, 'page', 1));
    }

    public static function porPagina(): int
    {
        $valor = Consulta::entero($_GET, 'per_page', self::POR_PAGINA_DEFECTO);
        return min(self::POR_PAGINA_MAXIMO, max(1, $valor));
    }
}
