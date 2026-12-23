<?php

declare(strict_types=1);

namespace App\Repositories\Clientes;

use App\Dominio\RangoEdad;
use App\Nucleo\Database;
use PDO;

/** El rango de edad de un cliente que ya existe: corregirlo a mano (el alta lo fija ClienteRepository::crear()). */
final class RangoDeEdadDeCliente
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Corrige a mano el rango de edad de un cliente (el tramo no envejece solo: migraciones 021 y 023) y anota que es de hoy. Solo un tramo
     * de adulto (RangoEdad::ADULTOS): un cliente no puede estar en «Menor de 18», y la base lo rechazaria igual. No pide ni guarda la fecha
     * de nacimiento. Devuelve el tramo que tenia, o null si el cliente no existe, esta anonimizado o el tramo pedido no es de un adulto.
     */
    public function corregir(int $id, string $rango): ?string
    {
        if (!in_array($rango, RangoEdad::ADULTOS, true)) {
            return null;
        }

        $stmt = $this->db->prepare(
            'UPDATE clientes c SET rango_de_edad = :rango, rango_de_edad_al = CURRENT_DATE
             FROM (SELECT id, rango_de_edad FROM clientes WHERE id = :id AND anonimizado_en IS NULL FOR UPDATE) antes
             WHERE c.id = antes.id
             RETURNING antes.rango_de_edad'
        );
        $stmt->execute([':rango' => $rango, ':id' => $id]);
        $antes = $stmt->fetchColumn();

        return $antes === false ? null : (string) $antes;
    }
}
