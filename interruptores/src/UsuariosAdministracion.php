<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Altas, cambios y bajas de usuarios (lo que hace `bin/usuarios.php`). Siempre queda al menos un editor. */
trait UsuariosAdministracion
{
    public function crear(string $nombre, string $rol, string $clave): void
    {
        $this->validarNombre($nombre);
        $this->validarRol($rol);
        $this->validarClave($clave);
        $this->modificar(function (array $datos) use ($nombre, $rol, $clave): array {
            if (isset($datos[$nombre])) {
                throw new \RuntimeException("Ya existe el usuario «{$nombre}».");
            }
            $datos[$nombre] = [
                'hash' => password_hash($clave, PASSWORD_DEFAULT),
                'rol' => $rol,
                'creado' => gmdate('Y-m-d\TH:i:s\Z', $this->ahora()),
                'intentos' => [],
            ];
            return $datos;
        });
    }

    public function cambiarClave(string $nombre, string $clave): void
    {
        $this->validarClave($clave);
        $this->modificar(function (array $datos) use ($nombre, $clave): array {
            $this->exigirExiste($datos, $nombre);
            $datos[$nombre]['hash'] = password_hash($clave, PASSWORD_DEFAULT);
            $datos[$nombre]['intentos'] = [];
            return $datos;
        });
    }

    public function cambiarRol(string $nombre, string $rol): void
    {
        $this->validarRol($rol);
        $this->modificar(function (array $datos) use ($nombre, $rol): array {
            $this->exigirExiste($datos, $nombre);
            if ($datos[$nombre]['rol'] === 'editor' && $rol !== 'editor') {
                $this->exigirOtroEditor($datos, $nombre);
            }
            $datos[$nombre]['rol'] = $rol;
            return $datos;
        });
    }

    public function borrar(string $nombre): void
    {
        $this->modificar(function (array $datos) use ($nombre): array {
            $this->exigirExiste($datos, $nombre);
            if ($datos[$nombre]['rol'] === 'editor') {
                $this->exigirOtroEditor($datos, $nombre);
            }
            unset($datos[$nombre]);
            return $datos;
        });
    }
}
