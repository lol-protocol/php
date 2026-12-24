<?php

declare(strict_types=1);

namespace App\Repositories\Catalogos;

use App\Repositories\Consultas;
use App\Dominio\MayoriaDeEdad;

final class PaisRepository
{
    use Consultas;

    /** Para poblar selects: codigo, nombre y la moneda que le corresponde. */
    public function listado(): array
    {
        return $this->db->query(
            'SELECT p.codigo, p.nombre, p.moneda_codigo
             FROM paises p
             ORDER BY p.nombre'
        )->fetchAll();
    }

    /**
     * El nombre y la edad de mayoria del pais $codigo (migracion 010), o null si
     * no esta en el catalogo: sirve tambien para saber si existe.
     *
     * @return array{nombre: string, mayoria_de_edad: int}|null
     */
    public function mayoriaDeEdad(string $codigo): ?array
    {
        $fila = $this->fila('SELECT nombre, mayoria_de_edad FROM paises WHERE codigo = :codigo', [':codigo' => $codigo]);
        if ($fila === null) {
            return null;
        }

        return ['nombre' => (string) $fila['nombre'], 'mayoria_de_edad' => (int) $fila['mayoria_de_edad']];
    }

    /** La edad de mayoria mas baja de todos los paises: el tope del selector de fecha, que no sabe todavia el pais. */
    public function menorMayoriaDeEdad(): int
    {
        return (int) $this->valor('SELECT COALESCE(MIN(mayoria_de_edad), :general) FROM paises', [':general' => MayoriaDeEdad::POR_DEFECTO]);
    }

    /**
     * Los paises cuya edad no es la general, para avisarlo en el formulario de alta,
     * agrupados por edad (de menor a mayor) con los nombres en orden alfabetico.
     *
     * @return array<int, list<string>> edad => nombres de paises
     */
    public function conMayoriaDeEdadDistinta(): array
    {
        $filas = $this->filas(
            'SELECT mayoria_de_edad, nombre FROM paises WHERE mayoria_de_edad <> :general ORDER BY mayoria_de_edad, nombre',
            [':general' => MayoriaDeEdad::POR_DEFECTO]
        );

        $porEdad = [];
        foreach ($filas as $fila) {
            $porEdad[(int) $fila['mayoria_de_edad']][] = (string) $fila['nombre'];
        }

        return $porEdad;
    }
}
