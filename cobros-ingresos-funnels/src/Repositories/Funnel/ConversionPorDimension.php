<?php

declare(strict_types=1);

namespace App\Repositories\Funnel;

use App\Repositories\ConsultasEnRango;
use App\Nucleo\Database;
use PDO;

/**
 * La conversion del funnel repartida por una dimension (canal, pais, genero y rango de edad), una fila por valor con sus etapas
 * (ver FunnelRepository, que da el resumen, la serie mensual y el recorrido de un cliente). Todas cuentan con las mismas columnas
 * (ETAPAS_SQL), asi que sus numeros no pueden discrepar entre si ni con el resumen.
 */
final class ConversionPorDimension
{
    use ConsultasEnRango;

    /**
     * Las columnas de cada etapa del funnel, para una consulta sobre usuarios_funnel: cuantos llegaron
     * (visitantes) y cuantos de ellos tienen fecha en cada etapa siguiente. COUNT(columna) cuenta
     * solo las filas donde la fecha existe. Las usan el resumen y todas las tablas «por ...», asi
     * que sus numeros no pueden discrepar.
     */
    public const ETAPAS_SQL = 'COUNT(*) AS visitantes,
                    COUNT(fecha_registro) AS registrados,
                    COUNT(fecha_lead) AS leads,
                    COUNT(fecha_conversion) AS clientes';

    /** Cuantos paises nombra la tabla «Conversion por pais» antes de juntar el resto en una fila «Otros». */
    public const PAISES_EN_LA_TABLA = 10;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** Conversion por canal de adquisicion. */
    public function porCanal(string $desde, string $hasta): array
    {
        return $this->porDimension('uf.canal', $desde, $hasta);
    }

    /**
     * Los PAISES_EN_LA_TABLA con mas visitantes, mas una fila «Otros (N paises)» con la suma de
     * los demas: sin ella la tabla no cuadraba con los visitantes del periodo. Un unico pais
     * sobrante se nombra en vez de esconderlo en «Otros (1 pais)». A igual cantidad de visitantes
     * va primero el de nombre menor, para que el corte no dependa del orden en que la base
     * devuelva los empates. Son pocas filas (a lo sumo el catalogo de paises), asi que el corte
     * se hace aca y no con un LIMIT.
     */
    public function porPais(string $desde, string $hasta): array
    {
        $paises = $this->porDimension('p.nombre', $desde, $hasta, 'JOIN paises p ON p.codigo = uf.pais_codigo');

        return self::conFilaDeOtros($paises, self::PAISES_EN_LA_TABLA);
    }

    /**
     * Deja las primeras $nombradas filas y suma las demas en una «Otros (N paises)». Si sobra una
     * sola, la deja como esta.
     *
     * @param array<int, array<string, mixed>> $filas ya ordenadas, con etiqueta, visitantes, registrados, leads y clientes
     * @return array<int, array<string, mixed>>
     */
    private static function conFilaDeOtros(array $filas, int $nombradas): array
    {
        if (count($filas) <= $nombradas + 1) {
            return $filas;
        }

        $resto = array_slice($filas, $nombradas);
        $otros = ['etiqueta' => sprintf('Otros (%d países)', count($resto))];
        foreach (['visitantes', 'registrados', 'leads', 'clientes'] as $columna) {
            $otros[$columna] = array_sum(array_map('intval', array_column($resto, $columna)));
        }

        return [...array_slice($filas, 0, $nombradas), $otros];
    }

    public function porGenero(string $desde, string $hasta): array
    {
        return $this->porDimension('uf.genero', $desde, $hasta);
    }

    public function porRangoEdad(string $desde, string $hasta): array
    {
        return $this->porDimension('uf.rango_de_edad', $desde, $hasta);
    }

    /**
     * Las etapas del funnel de los usuarios del periodo, agrupadas por $etiquetaSql (cada fila trae
     * etiqueta, visitantes, registrados, leads y clientes), de mas a menos visitantes y, a igual
     * cantidad, por etiqueta. usuarios_funnel es `uf`; $uniones agrega los JOIN que la etiqueta
     * necesite. $etiquetaSql y $uniones son siempre fijos, definidos en este archivo, nunca entrada de usuario.
     *
     * @return array<int, array<string, mixed>>
     */
    private function porDimension(string $etiquetaSql, string $desde, string $hasta, string $uniones = ''): array
    {
        return $this->filasEnRango(
            "SELECT {$etiquetaSql} AS etiqueta, " . self::ETAPAS_SQL . "
             FROM usuarios_funnel uf {$uniones}
             WHERE uf.fecha_visita BETWEEN :desde AND :hasta
             GROUP BY etiqueta ORDER BY visitantes DESC, etiqueta",
            $desde,
            $hasta
        );
    }
}
