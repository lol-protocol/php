<?php

declare(strict_types=1);

require_once __DIR__ . '/FormaAlerta.php';

/** Regla de alerta: el usuario aparece en otro país en menos horas de las que alcanzaría para viajar. */
final class ReglaCambioDePais
{
    /** Cada acción con país de IP, junto a la anterior del mismo usuario (LAG): de ahí salen los cambios de país. */
    private const CTE = <<<'SQL'
        WITH cambios AS (
            SELECT a.usuario_id, u.nombre, LAG(a.ip_pais_codigo) OVER ventana AS pais_anterior, a.ip_pais_codigo AS pais_actual,
                   LAG(a.marca_temporal) OVER ventana AS tiempo_anterior, a.marca_temporal AS tiempo_actual
            FROM acciones a JOIN usuarios u ON u.id = a.usuario_id
            WHERE a.ip_pais_codigo IS NOT NULL
            WINDOW ventana AS (PARTITION BY a.usuario_id ORDER BY a.marca_temporal)
        )
        SQL;

    /** Cambio de país "imposible": otro país que la acción anterior, en menos horas que la ventana (:horas). */
    private const CONDICION = <<<'SQL'
        pais_anterior IS NOT NULL AND pais_anterior <> pais_actual AND (EXTRACT(EPOCH FROM (tiempo_actual - tiempo_anterior)) / 3600) < :horas
        SQL;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param int $umbral Sensibilidad 0-100: más alto = ventana de tiempo más amplia cuenta como "cambio imposible".
     * @return array{total_events: int, total_users_affected: int, top: list<array<string,mixed>>}
     */
    public function alerta(int $umbral): array
    {
        // LIMITE_USUARIOS es sobre usuarios distintos, no filas: sin el DISTINCT ON,
        // un usuario con varios pares de país "imposibles" ocuparía varios lugares
        // del LIMIT -- se queda solo con su par más frecuente (más reciente si empata).
        $stmt = $this->pdo->prepare(
            self::CTE . ',
             por_usuario AS (
                 SELECT DISTINCT ON (usuario_id) usuario_id, nombre, pais_anterior, pais_actual, COUNT(*) AS cantidad, MAX(tiempo_actual) AS last_seen
                 FROM cambios
                 WHERE ' . self::CONDICION . '
                 GROUP BY usuario_id, nombre, pais_anterior, pais_actual
                 ORDER BY usuario_id, COUNT(*) DESC, MAX(tiempo_actual) DESC, pais_actual
             )
             SELECT usuario_id AS id, nombre, pais_anterior, pais_actual, cantidad, last_seen
             FROM por_usuario
             ORDER BY cantidad DESC, usuario_id
             LIMIT :limite'
        );
        $stmt->bindValue('horas', self::ventanaHoras($umbral));
        $stmt->bindValue('limite', FormaAlerta::LIMITE_USUARIOS, PDO::PARAM_INT);
        $stmt->execute();

        return FormaAlerta::armar(
            $this->resumen($umbral),
            $stmt->fetchAll(),
            fn (array $f) => ['previous_country' => $f['pais_anterior'], 'current_country' => $f['pais_actual']]
        );
    }

    /** @return array{total:int, usuarios:int} Cambios de país imposibles con esa sensibilidad, y de cuántos usuarios distintos. */
    public function resumen(int $umbral): array
    {
        $stmt = $this->pdo->prepare(
            self::CTE . ' SELECT COUNT(*) AS total, COUNT(DISTINCT usuario_id) AS usuarios FROM cambios WHERE ' . self::CONDICION
        );
        $stmt->bindValue('horas', self::ventanaHoras($umbral));
        $stmt->execute();
        $fila = $stmt->fetch();

        return ['total' => (int) $fila['total'], 'usuarios' => (int) $fila['usuarios']];
    }

    /** Horas por debajo de las cuales un cambio de país es "imposible": 0.5 h con umbral 0, hasta 4 h con umbral 100. */
    private static function ventanaHoras(int $umbral): float
    {
        return 0.5 + (max(0, min(100, $umbral)) / 100) * 3.5;
    }
}
