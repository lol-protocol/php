<?php

declare(strict_types=1);

require_once __DIR__ . '/FormaAlerta.php';

/** Regla de alerta: la IP de la acción es de un país distinto al que declaró el usuario. */
final class ReglaIpFueraDelPais
{
    /** La condición SQL (alias: a = acciones, u = usuarios). */
    private const CONDICION = 'a.ip_pais_codigo IS NOT NULL AND a.ip_pais_codigo <> u.pais_codigo';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** La misma regla que CONDICION, para una acción ya leída (la tarjeta del timeline marca ip_mismatch). */
    public static function aplica(?string $paisDeLaIp, string $paisDelUsuario): bool
    {
        return $paisDeLaIp !== null && $paisDeLaIp !== $paisDelUsuario;
    }

    /** @return array{total_events: int, total_users_affected: int, top: list<array<string,mixed>>} */
    public function alerta(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.nombre, u.pais_codigo, COUNT(*) AS cantidad, MAX(a.marca_temporal) AS last_seen
             FROM acciones a JOIN usuarios u ON u.id = a.usuario_id
             WHERE ' . self::CONDICION . '
             GROUP BY u.id, u.nombre, u.pais_codigo
             ORDER BY cantidad DESC, u.id
             LIMIT :limite'
        );
        $stmt->bindValue('limite', FormaAlerta::LIMITE_USUARIOS, PDO::PARAM_INT);
        $stmt->execute();

        return FormaAlerta::armar($this->resumen(), $stmt->fetchAll(), fn (array $f) => ['country' => $f['pais_codigo']]);
    }

    /** @return array{total:int, usuarios:int} Acciones con la IP fuera del país, y de cuántos usuarios distintos. */
    public function resumen(): array
    {
        $fila = $this->pdo->query(
            'SELECT COUNT(*) AS total, COUNT(DISTINCT a.usuario_id) AS usuarios
             FROM acciones a JOIN usuarios u ON u.id = a.usuario_id
             WHERE ' . self::CONDICION
        )->fetch();

        return ['total' => (int) $fila['total'], 'usuarios' => (int) $fila['usuarios']];
    }
}
