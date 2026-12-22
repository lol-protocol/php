<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Entrar: comprobar la clave, contar los fallos por origen y bloquear al llegar al máximo. */
trait UsuariosAcceso
{
    private static ?string $hashFicticio = null;

    public function bloqueado(string $nombre, string $origen = 'local'): bool
    {
        $u = $this->leer()[$nombre] ?? null;
        return $u !== null && Intentos::bloqueadoEn($u, $origen, $this->ahora());
    }

    /**
     * Comprueba la clave. Devuelve nombre y rol si es correcta, o null.
     * Cuenta los fallos del origen y bloquea ese origen al llegar al máximo.
     *
     * @return array{nombre: string, rol: string}|null
     */
    public function verificar(string $nombre, string $clave, string $origen = 'local'): ?array
    {
        $resultado = null;
        $this->modificar(function (array $datos) use ($nombre, $clave, $origen, &$resultado): array {
            $u = $datos[$nombre] ?? null;
            if ($u === null) {
                // Mismo trabajo que con un usuario real: no se nota si el nombre existe.
                password_verify($clave, self::hashFicticio());
                return $datos;
            }
            $ahora = $this->ahora();
            $u['intentos'] = Intentos::podar($u['intentos'] ?? [], $ahora);
            if (Intentos::bloqueadoEn($u, $origen, $ahora)) {
                // Mismo trabajo que con una clave comprobada: no se nota el bloqueo por el tiempo.
                password_verify($clave, self::hashFicticio());
                $datos[$nombre] = $u;
                return $datos;
            }
            if (!password_verify($clave, $u['hash'])) {
                $i = $u['intentos'][$origen] ?? ['fallos' => 0];
                $i['fallos'] = (int) $i['fallos'] + 1;
                $i['ultimo'] = $ahora;
                if ($i['fallos'] >= self::MAX_FALLOS) {
                    $i['bloqueado_hasta'] = $ahora + self::BLOQUEO_SEGUNDOS;
                    $i['fallos'] = 0;
                }
                $u['intentos'][$origen] = $i;
                $datos[$nombre] = $u;
                return $datos;
            }
            unset($u['intentos'][$origen]);
            $datos[$nombre] = $u;
            $resultado = ['nombre' => $nombre, 'rol' => (string) $u['rol']];
            return $datos;
        });
        return $resultado;
    }

    private static function hashFicticio(): string
    {
        return self::$hashFicticio ??= password_hash('clave-que-nadie-usa', PASSWORD_DEFAULT);
    }
}
