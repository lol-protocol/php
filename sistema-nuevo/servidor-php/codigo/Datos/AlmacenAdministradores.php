<?php

declare(strict_types=1);

namespace SistemaNuevo\Datos;


/** Credenciales de los administradores del panel (login). */
final class AlmacenAdministradores extends Almacen
{
    /** Hash bcrypt del usuario dado, o null si no existe. */
    public function claveHash(string $usuario): ?string
    {
        $stmt = $this->ejecutar('SELECT clave_hash FROM administradores WHERE usuario = ?', [$usuario]);
        $valor = $stmt->fetchColumn();
        return $valor === false ? null : $valor;
    }
}
