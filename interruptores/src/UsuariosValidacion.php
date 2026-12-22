<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Lo que `Usuarios` exige antes de tocar el archivo: nombre, rol y clave válidos, y que quede un editor. */
trait UsuariosValidacion
{
    private function validarNombre(string $nombre): void
    {
        if (preg_match('/^[a-z0-9][a-z0-9._-]{2,31}$/', $nombre) !== 1) {
            throw new \InvalidArgumentException('El nombre debe tener de 3 a 32 caracteres: minúsculas, números, punto, guion o guion bajo.');
        }
    }

    private function validarRol(string $rol): void
    {
        if (!in_array($rol, self::ROLES, true)) {
            throw new \InvalidArgumentException('El rol debe ser «lector» o «editor».');
        }
    }

    private function validarClave(string $clave): void
    {
        $largo = strlen($clave);
        if ($largo < self::CLAVE_MIN || $largo > self::CLAVE_MAX) {
            throw new \InvalidArgumentException('La clave debe tener entre ' . self::CLAVE_MIN . ' y ' . self::CLAVE_MAX . ' caracteres.');
        }
    }

    /** @param array<string, mixed> $datos */
    private function exigirExiste(array $datos, string $nombre): void
    {
        if (!isset($datos[$nombre])) {
            throw new \RuntimeException("No existe el usuario «{$nombre}».");
        }
    }

    /** @param array<string, mixed> $datos */
    private function exigirOtroEditor(array $datos, string $nombre): void
    {
        foreach ($datos as $otro => $u) {
            if ($otro !== $nombre && $u['rol'] === 'editor') {
                return;
            }
        }
        throw new \RuntimeException('Tiene que quedar al menos un editor.');
    }
}
