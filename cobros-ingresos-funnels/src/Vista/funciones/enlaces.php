<?php

declare(strict_types=1);

// Los helpers de las vistas para armar enlaces: los que conservan los filtros de la URL y el de la ficha de un cliente.

/** URL actual (?page=...&filtro=...) con un parametro reemplazado, para los links de paginacion. */
function url_con_parametro(string $clave, string|int $valor): string
{
    return url_con_parametros([$clave => $valor]);
}

/**
 * URL actual con varios parametros cambiados a la vez; el que vale null se
 * saca. Para los links de la paginacion por cursor, donde pedir "mas antiguas"
 * es poner un parametro y sacar el otro.
 *
 * @param array<string, string|int|null> $cambios
 */
function url_con_parametros(array $cambios): string
{
    $params = \App\Vista\Avisos::sinConfirmaciones($_GET);
    foreach ($cambios as $clave => $valor) {
        if ($valor === null) {
            unset($params[$clave]);
        } else {
            $params[$clave] = $valor;
        }
    }
    return '?' . http_build_query($params);
}

/** El enlace «Exportar CSV» de una pantalla (con los mismos filtros de la URL, sin la pagina) y que trae el archivo. */
function enlace_csv(string $pagina, string $detalle): string
{
    return '<p class="subtitulo"><a href="' . e(url_con_parametros(['page' => $pagina, 'pagina' => null])) . '">Exportar CSV</a> · '
        . e($detalle) . '</p>';
}

/** El nombre de un cliente como enlace a su ficha. */
function enlace_a_cliente(int|string $id, string $nombre): string
{
    return '<a href="?page=cliente&id=' . (int) $id . '">' . e($nombre) . '</a>';
}

/**
 * Un email como enlace para escribirle. En el destino se codifica: un «?», un «&» o un «%» son validos en un email, y sin codificar
 * «a?bcc=otro@ejemplo.com» le ponia copia oculta a un tercero a quien escribiera. La «@» se deja como esta.
 */
function enlace_de_correo(string $email): string
{
    return '<a href="mailto:' . e(str_replace('%40', '@', rawurlencode($email))) . '">' . e($email) . '</a>';
}
