<?php

declare(strict_types=1);

namespace App\Vista;

use Generator;
use PDO;

/**
 * @phpstan-type Pagina array{filas: array, total: int, totalPaginas: int, pagina: int}
 * @phpstan-type ConsultaDeListado array{columnas: string, desde: string, orden: string, params?: array<string, string>, desdeDelConteo?: string|null}
 */
final class Paginacion
{
    public const POR_PAGINA = 25;

    public static function pagina(): int
    {
        return max(1, (int) ($_GET['pagina'] ?? 1));
    }

    public static function offset(int $pagina): int
    {
        return ($pagina - 1) * self::POR_PAGINA;
    }

    /**
     * La pagina pedida, recortada a las que realmente existen. Sin esto,
     * "?pagina=5000" sobre cuatro paginas de datos devolvia una tabla vacia
     * rotulada "Pagina 5000 de 4" (y sin link util para volver, porque
     * Anterior apuntaba a la 4999), y "?pagina=9999999999999999999" hacia
     * desbordar el entero: ($pagina - 1) * POR_PAGINA pasaba a float y
     * reventaba con un 500 en las cuatro pantallas paginadas.
     */
    public static function acotar(int $pagina, int $totalFilas): int
    {
        return min(max(1, $pagina), self::totalPaginas($totalFilas));
    }

    public static function totalPaginas(int $totalFilas): int
    {
        return max(1, (int) ceil($totalFilas / self::POR_PAGINA));
    }

    /**
     * Una pagina de un listado: cuenta las filas de la consulta, acota la pagina
     * pedida a las que existen y trae solo las filas de esa pagina. Es el esqueleto
     * que repetian BoletaRepository::listado(), ClienteRepository::buscar() y
     * PagoRepository::listado(); lo propio de cada uno (columnas, tablas, filtros)
     * queda en su repositorio.
     *
     * $desde es lo que va despues de FROM: tablas, joins y el WHERE, con los
     * :marcadores de $params. $desdeDelConteo es lo mismo para el COUNT cuando
     * alcanza algo mas barato (la tabla en vez de la vista que suma los pagos, o
     * sin un join que no cambia la cantidad); sin el se cuenta sobre $desde.
     * $orden es el ORDER BY y tiene que dar un orden total, con desempate por id:
     * si no, dos filas empatadas pueden cambiar de lugar entre una pagina y la
     * siguiente.
     *
     * @param array<string, string> $params los marcadores de $desde (y de $desdeDelConteo)
     * @return Pagina
     */
    public static function consultar(
        PDO $db,
        string $columnas,
        string $desde,
        string $orden,
        array $params,
        int $pagina,
        ?string $desdeDelConteo = null,
    ): array {
        $stmtTotal = $db->prepare('SELECT COUNT(*) FROM ' . ($desdeDelConteo ?? $desde));
        $stmtTotal->execute($params);
        $total = (int) $stmtTotal->fetchColumn();
        $pagina = self::acotar($pagina, $total);

        $stmt = $db->prepare("SELECT {$columnas} FROM {$desde} ORDER BY {$orden} LIMIT :limite OFFSET :offset");
        foreach ($params as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        $stmt->bindValue(':limite', self::POR_PAGINA, PDO::PARAM_INT);
        $stmt->bindValue(':offset', self::offset($pagina), PDO::PARAM_INT);
        $stmt->execute();

        return [
            'filas' => $stmt->fetchAll(),
            'total' => $total,
            'totalPaginas' => self::totalPaginas($total),
            'pagina' => $pagina,
        ];
    }

    /**
     * consultar() con las piezas ya armadas en un arreglo: lo que hace cada listado (boletas, pagos, notas, cobranza) con la
     * consulta que arma una sola vez para su pagina y su exportacion. Sin 'params' no hay marcadores; sin 'desdeDelConteo' se cuenta
     * sobre 'desde'.
     *
     * @param ConsultaDeListado $consulta
     * @return Pagina
     */
    public static function consultarArmada(PDO $db, array $consulta, int $pagina): array
    {
        return self::consultar(
            $db,
            columnas: $consulta['columnas'],
            desde: $consulta['desde'],
            orden: $consulta['orden'],
            params: $consulta['params'] ?? [],
            pagina: $pagina,
            desdeDelConteo: $consulta['desdeDelConteo'] ?? null,
        );
    }

    /**
     * recorrer() con las mismas piezas que consultarArmada(): todas las filas de la consulta, para exportar.
     *
     * @param ConsultaDeListado $consulta
     * @return Generator<int, array<string, mixed>>
     */
    public static function recorrerArmada(PDO $db, array $consulta): Generator
    {
        return self::recorrer($db, $consulta['columnas'], $consulta['desde'], $consulta['orden'], $consulta['params'] ?? []);
    }

    /**
     * TODAS las filas de la misma consulta que consultar() pagina (mismos $columnas, $desde, $orden y $params), de a
     * una y sin tenerlas juntas en memoria: es lo que usa una exportacion, que no puede cortar en paginas. Lo hace
     * RecorridoDeFilas, con un cursor de PostgreSQL; esto queda aca para que las exportaciones sigan pidiendolo
     * junto a consultar().
     *
     * @param array<string, string> $params los marcadores de $desde
     * @return Generator<int, array<string, mixed>>
     */
    public static function recorrer(
        PDO $db,
        string $columnas,
        string $desde,
        string $orden,
        array $params,
        int $lote = RecorridoDeFilas::POR_LOTE,
    ): Generator {
        return RecorridoDeFilas::filas($db, $columnas, $desde, $orden, $params, $lote);
    }
}
