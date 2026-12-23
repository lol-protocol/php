<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

require_once __DIR__ . '/Archivos.php';
require_once __DIR__ . '/Tiempo.php';
require_once __DIR__ . '/ConReloj.php';
require_once __DIR__ . '/Intentos.php';
require_once __DIR__ . '/UsuariosAcceso.php';
require_once __DIR__ . '/UsuariosAdministracion.php';
require_once __DIR__ . '/UsuariosValidacion.php';

/**
 * Usuarios del panel: contraseña hasheada y un rol.
 *
 *  - lector: ve el panel y el registro de cambios, no cambia nada.
 *  - editor: además enciende y apaga.
 *
 * Bloqueo por usuario y origen: tras MAX_FALLOS claves incorrectas seguidas desde un
 * mismo origen (la IP guardada), ese origen queda bloqueado BLOQUEO_SEGUNDOS. Otro origen
 * sigue pudiendo entrar: así, quien falla desde su propia red no bloquea a la persona real.
 * Los fallos cuentan solo dentro de esa misma ventana de BLOQUEO_SEGUNDOS.
 *
 * Un usuario que no existe responde igual que uno que sí existe (mismo tiempo, mismo
 * mensaje), para no revelar qué nombres hay. Un origen bloqueado también responde igual que
 * una clave mala: el bloqueo solo se ve en el registro de accesos, nunca en la respuesta.
 *
 * Archivo: var/usuarios.json, fuera de git. Nunca se imprime un hash.
 */
final class Usuarios
{
    public const ROLES = ['lector', 'editor'];
    public const MAX_FALLOS = 5;
    public const BLOQUEO_SEGUNDOS = 900;
    /** Lo que vale como nombre de usuario (también filtra lo que se anota en el registro de accesos). */
    public const NOMBRE_VALIDO = '/^[a-z0-9][a-z0-9._-]{2,31}\z/';

    private const CLAVE_MIN = 12;
    private const CLAVE_MAX = 72; // password_hash con bcrypt no usa más de 72 bytes

    use ConReloj;
    use UsuariosValidacion;
    use UsuariosAcceso;
    use UsuariosAdministracion;

    /** @param (\Closure(): int)|null $reloj solo para pruebas */
    public function __construct(
        private readonly string $ruta,
        ?\Closure $reloj = null,
    ) {
        $this->reloj = $reloj;
    }

    public function hay(): bool
    {
        return $this->leer() !== [];
    }

    /** @return array<string, array{rol: string, creado: string}> sin hashes ni intentos */
    public function listar(): array
    {
        $salida = [];
        foreach ($this->leer() as $nombre => $u) {
            $salida[$nombre] = ['rol' => $u['rol'], 'creado' => $u['creado']];
        }
        return $salida;
    }

    /**
     * Rol actual de un usuario, o null si ya no existe. Sirve para refrescar una sesión abierta.
     *
     * @return array{nombre: string, rol: string}|null
     */
    public function buscar(string $nombre): ?array
    {
        $u = $this->leer()[$nombre] ?? null;
        return $u === null ? null : ['nombre' => $nombre, 'rol' => (string) $u['rol']];
    }

    // --- internas --------------------------------------------------------------

    /** @return array<string, array<string, mixed>> */
    private function leer(): array
    {
        return Archivos::leerJson($this->ruta, 'usuarios');
    }

    /**
     * Lee, cambia y escribe todo bajo un bloqueo exclusivo: dos cambios a la vez no se pisan.
     * Guarda los hashes de las claves: archivo y bloqueo solo para el dueño (MODO_PRIVADO).
     *
     * @param callable(array<string, array<string, mixed>>): array<string, array<string, mixed>> $cambio
     */
    private function modificar(callable $cambio): void
    {
        Archivos::conBloqueo($this->ruta, 'los usuarios', function () use ($cambio): void {
            Archivos::escribirAtomico($this->ruta, Archivos::aJson($cambio($this->leer())), Archivos::MODO_PRIVADO);
        }, Archivos::MODO_PRIVADO);
    }
}
