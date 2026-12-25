<?php

declare(strict_types=1);

namespace App\Repositories\Reportes;

use App\Repositories\Consultas;

/**
 * Segmentacion de clientes por facturacion (pais/ciudad/idioma/genero/edad). Separado de ClienteRepository porque
 * responde "quien nos genera mas ingresos" en vez de "leer/escribir un cliente". El LTV esta en LtvRepository.
 */
final class SegmentacionRepository
{
    use Consultas;

    /**
     * Las cinco segmentaciones del Dashboard (pais, ciudad, idioma, genero y
     * rango de edad), cada una con los $limite que mas facturaron en USD, de
     * mayor a menor, en UNA consulta.
     *
     * Antes eran cinco, y cada una recorria todas las boletas de todos los
     * clientes para sumar lo que facturo cada uno: con 120 mil boletas, 1,6
     * segundos solo en esto. Ahora se calcula una vez lo que facturo cada
     * cliente y las cinco agrupaciones parten de ese resultado (285 ms, con los
     * mismos numeros: cada dimension reparte la misma facturacion y los mismos
     * clientes, que es lo que comprueba MonedaYSegmentacionTest).
     *
     * Los clientes sin boletas vigentes no aparecen: no facturaron. La
     * etiqueta de cada fila es el valor tal cual esta guardado (el rango de
     * edad sale de RangoEdad); los titulos que se muestran los pone quien
     * dibuja. La ciudad es la excepcion: se escribe a mano, asi que se agrupa
     * por su clave (claveDeCiudadSql()) y por pais, y se muestra con la grafia
     * que mas clientes usan y el pais entre parentesis: «Santiago (Chile)».
     *
     * @return array<string, list<array{etiqueta: string, clientes: int|string, total_facturado: string}>>
     *         con las claves 'pais', 'ciudad', 'idioma', 'genero' y 'rango_edad', siempre las cinco
     */
    public function topPorDimensiones(int $limite = 5): array
    {
        $limite = max(0, $limite);   // se interpola: es un entero, nunca entrada de usuario
        $edad = 'base.rango_de_edad';
        $claveCiudad = self::claveDeCiudadSql('base.ciudad');
        $filas = $this->db->query(
            "WITH f AS MATERIALIZED (
                 SELECT b.cliente_id, SUM(b.monto * b.tasa_a_usd) AS total
                 FROM boletas b
                 WHERE NOT b.anulada GROUP BY b.cliente_id
             ), base AS MATERIALIZED (
                 SELECT c.pais_codigo, c.ciudad, c.idioma, c.genero, c.rango_de_edad, f.total
                 FROM f JOIN clientes c ON c.id = f.cliente_id
             )
             (SELECT 'pais' AS dimension, p.nombre AS etiqueta, COUNT(*) AS clientes, SUM(base.total) AS total_facturado
                FROM base JOIN paises p ON p.codigo = base.pais_codigo
                GROUP BY p.nombre ORDER BY total_facturado DESC LIMIT {$limite})
             UNION ALL (SELECT 'ciudad', mode() WITHIN GROUP (ORDER BY base.ciudad) || ' (' || p.nombre || ')', COUNT(*), SUM(base.total) AS t
                FROM base JOIN paises p ON p.codigo = base.pais_codigo
                GROUP BY base.pais_codigo, p.nombre, {$claveCiudad} ORDER BY t DESC, 2 LIMIT {$limite})
             UNION ALL (SELECT 'idioma', base.idioma, COUNT(*), SUM(base.total) AS t FROM base GROUP BY base.idioma ORDER BY t DESC LIMIT {$limite})
             UNION ALL (SELECT 'genero', base.genero, COUNT(*), SUM(base.total) AS t FROM base GROUP BY base.genero ORDER BY t DESC LIMIT {$limite})
             UNION ALL (SELECT 'rango_edad', {$edad} AS e, COUNT(*), SUM(base.total) AS t FROM base GROUP BY e ORDER BY t DESC LIMIT {$limite})"
        )->fetchAll();

        $porDimension = ['pais' => [], 'ciudad' => [], 'idioma' => [], 'genero' => [], 'rango_edad' => []];
        foreach ($filas as $fila) {
            $dimension = $fila['dimension'];
            unset($fila['dimension']);
            $porDimension[$dimension][] = $fila;
        }

        return $porDimension;
    }

    /** Las letras con tilde del espanol y el portugues, y la letra simple en que se pliegan (mismo largo, una a una). */
    private const CON_TILDE = 'ÁÀÂÃÄÉÈÊËÍÌÎÏÓÒÔÕÖÚÙÛÜÑÇáàâãäéèêëíìîïóòôõöúùûüñç';
    private const SIN_TILDE = 'AAAAAEEEEIIIIOOOOOUUUUNCaaaaaeeeeiiiiooooouuuunc';

    /**
     * La clave por la que se agrupan las ciudades: en minusculas, sin tildes y con los
     * espacios de los bordes y los repetidos de adentro fuera, para que «Bogotá», «bogota» y
     * « BOGOTA » sean la misma. La ciudad se escribe a mano y la base no la normaliza.
     *
     * Solo funciones que trae PostgreSQL: unaccent es una extension y pide permisos que la base
     * de produccion puede no dar (ver la migracion 006). El plegado de tildes va antes de pasar a
     * minusculas para que no dependa del idioma de la base: lower() con la configuracion "C" no
     * toca las mayusculas con tilde. $columna es siempre una expresion fija del codigo.
     */
    public static function claveDeCiudadSql(string $columna): string
    {
        return sprintf(
            "lower(translate(btrim(regexp_replace(%s, '\\s+', ' ', 'g')), '%s', '%s'))",
            $columna,
            self::CON_TILDE,
            self::SIN_TILDE
        );
    }
}
