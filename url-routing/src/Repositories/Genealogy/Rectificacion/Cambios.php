<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Rectificacion;

use App\Repositories\Genealogy\SupresionRepository;
use App\Support\Privacidad;

/**
 * Checking and applying one correction in a transaction.
 *
 * Part of App\Repositories\Genealogy\RectificacionRepository (its constants and state): it only holds the methods.
 */
trait Cambios
{
    /**
     * @return array{campo: string, aplicada: bool, antes_oculta: bool, despues_oculta: bool, correccion: int|null, aviso_grupo: string|null}
     */
    private function cambiar(int $id, string $campo, string $nuevo, ?int $suceso, ?int $pedido, bool $aplicar): array
    {
        $fila = $this->db->fetchOne('SELECT apellidos, grupo_id FROM personas WHERE id = ?', [$id]);
        if ($fila === null) {
            throw new \DomainException("No existe la persona {$id}.");
        }
        [$tabla, $columna] = explode('.', $campo);

        if ($tabla === 'sucesos') {
            if ($suceso === null) {
                throw new \DomainException("{$campo} es de un suceso: falta --suceso=N (ver `php bin/persona.php acceso {$id}`).");
            }
            $this->comprobarSuceso($id, $suceso);
            $donde = $suceso;
        } else {
            if ($suceso !== null) {
                throw new \DomainException("--suceso solo va con los campos de sucesos, no con {$campo}.");
            }
            $donde = $id;
        }

        $actual = $this->db->fetchValue("SELECT {$columna} FROM {$tabla} WHERE id = ?", [$donde]);
        if ((string)$actual === $nuevo) {
            throw new \DomainException("{$campo} ya tiene ese valor: no hay nada que corregir.");
        }

        $supresion = new SupresionRepository($this->db, $this->privacidad);
        $antes = $supresion->oculta($id);
        if ($this->db->execute("UPDATE {$tabla} SET {$columna} = ?, actualizado_en = CURRENT_TIMESTAMP WHERE id = ?", [$nuevo, $donde]) !== 1) {
            throw new \DomainException("El cambio no tocó exactamente una fila: no se hizo nada.");
        }
        $despues = $supresion->oculta($id);

        // Recording validates the pedido too (it must be about this persona), so a bad --pedido stops the change.
        $correccion = $supresion->rectificar($id, $campo, $pedido);

        return [
            'campo' => $campo,
            'aplicada' => $aplicar,
            'antes_oculta' => $antes,
            'despues_oculta' => $despues,
            'correccion' => $aplicar ? $correccion : null,
            'aviso_grupo' => $campo === 'personas.apellidos' ? $this->avisoDelGrupo($fila['grupo_id'], $nuevo) : null,
        ];
    }

    /** @throws \DomainException unless $suceso is an event this persona is the only subject of */
    private function comprobarSuceso(int $id, int $suceso): void
    {
        if ($this->db->fetchValue('SELECT 1 FROM sucesos WHERE id = ?', [$suceso]) === null) {
            throw new \DomainException("No existe el suceso {$suceso}.");
        }
        $principales = array_map('intval', array_column($this->db->fetchAll(
            'SELECT persona_id FROM suceso_participantes WHERE suceso_id = ? AND rol = ?',
            [$suceso, Privacidad::ROL_PRINCIPAL]
        ), 'persona_id'));
        if (!in_array($id, $principales, true)) {
            throw new \DomainException("La persona {$id} no es el sujeto del suceso {$suceso}.");
        }
        if (count($principales) !== 1) {
            throw new \DomainException("El suceso {$suceso} tiene más de un sujeto: también son datos de las otras personas. Se corrige a mano (docs/SOLICITUDES.md).");
        }
    }
}
