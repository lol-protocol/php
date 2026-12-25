<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Nucleo\Database;

/** Como se borra lo que crean las altas por HTTP (el servidor commitea), con su auditoria. Lo usa AltasTestCase. */
trait BorradoDeAltas
{
    protected static function borrarBoletaConTodo(int $id): void
    {
        $db = Database::connection();
        foreach ([
            "DELETE FROM auditoria WHERE entidad = 'pago' AND entidad_id IN (SELECT id FROM pagos WHERE boleta_id = :id)",
            "DELETE FROM auditoria WHERE entidad = 'nota_credito' AND entidad_id IN (SELECT id FROM notas_credito WHERE boleta_id = :id)",
            "DELETE FROM auditoria WHERE entidad = 'boleta' AND entidad_id = :id",
            'DELETE FROM notas_credito WHERE boleta_id = :id',
            'DELETE FROM pagos WHERE boleta_id = :id',
            'DELETE FROM boletas WHERE id = :id',
        ] as $sql) {
            $db->prepare($sql)->execute([':id' => $id]);
        }
    }

    /** @deprecated desde 25-dic-2026: solo se usaba con clientes, y eso lo hace borrarClienteAlTerminar(). */
    protected static function borrarEntidad(string $tabla, string $entidad, int $id): void
    {
        $db = Database::connection();
        $db->prepare('DELETE FROM auditoria WHERE entidad = :entidad AND entidad_id = :id')->execute([':entidad' => $entidad, ':id' => $id]);
        $db->prepare("DELETE FROM {$tabla} WHERE id = :id")->execute([':id' => $id]);
    }

    /** Borra al terminar, aunque el test falle, las boletas que tengan ese valor en $columna (concepto o cliente_id). */
    protected function borrarBoletasAlTerminar(string $columna, int|string $valor): void
    {
        $this->alTerminar(static function () use ($columna, $valor): void {
            $boletas = Database::connection()->prepare("SELECT id FROM boletas WHERE {$columna} = :valor");
            $boletas->execute([':valor' => $valor]);
            foreach ($boletas->fetchAll(\PDO::FETCH_COLUMN) as $id) {
                self::borrarBoletaConTodo((int) $id);
            }
        });
    }

    protected function borrarClienteAlTerminar(string $email): void
    {
        $this->alTerminar(static function () use ($email): void {
            $db = Database::connection();
            $db->prepare("DELETE FROM auditoria WHERE entidad = 'cliente' AND entidad_id IN (SELECT id FROM clientes WHERE email = :e)")->execute([':e' => $email]);
            $db->prepare('DELETE FROM clientes WHERE email = :e')->execute([':e' => $email]);
        });
    }

    protected function olvidarToken(string $token): void
    {
        $this->alTerminar(static fn () => Database::connection()
            ->prepare('DELETE FROM envios_formulario WHERE token = :token')
            ->execute([':token' => $token]));
    }
}
