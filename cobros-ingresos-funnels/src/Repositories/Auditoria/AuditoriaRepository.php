<?php

declare(strict_types=1);

namespace App\Repositories\Auditoria;

use App\Nucleo\Database;
use LogicException;
use PDO;

final class AuditoriaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Registra la accion. Punto unico usado por los controllers para no
     * repetir el registrar() en cada uno.
     *
     * Sin login (ver _Garbage/README.md) no existe mas "el usuario de la
     * sesion actual": todo queda atribuido a usuario_id = NULL, que
     * listado() muestra como "Sistema". Las entradas de auditoria de antes
     * de sacar el login, con su usuario_id real, no se tocaron.
     *
     * Exige estar dentro de Database::transaccion(): la entrada tiene que
     * quedar en la misma transaccion que el cambio que describe, o un cambio
     * puede quedar sin auditar si la segunda escritura falla. Asi era en ocho
     * flujos (altas, ediciones, usuarios); con la exigencia, un flujo nuevo
     * que se olvide la transaccion falla en los tests en vez de en silencio.
     */
    public static function auditar(string $accion, string $entidad, int $entidadId, string $detalle): void
    {
        if (!Database::connection()->inTransaction()) {
            throw new LogicException(sprintf(
                'La auditoría de "%s %s #%d" tiene que registrarse dentro de Database::transaccion(), junto con el cambio que describe.',
                $accion,
                $entidad,
                $entidadId
            ));
        }

        (new self())->registrar(null, $accion, $entidad, $entidadId, $detalle);
    }

    public function registrar(?int $usuarioId, string $accion, string $entidad, int $entidadId, string $detalle): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO auditoria (usuario_id, accion, entidad, entidad_id, detalle)
             VALUES (:usuario_id, :accion, :entidad, :entidad_id, :detalle)'
        );
        $stmt->execute([
            ':usuario_id' => $usuarioId,
            ':accion' => $accion,
            ':entidad' => $entidad,
            ':entidad_id' => $entidadId,
            ':detalle' => $detalle,
        ]);
    }
}
