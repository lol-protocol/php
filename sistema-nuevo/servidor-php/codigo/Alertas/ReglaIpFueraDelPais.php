<?php

declare(strict_types=1);

namespace SistemaNuevo\Alertas;

/** Regla de alerta: la IP de la acción es de un país distinto al que declaró el usuario. */
final class ReglaIpFueraDelPais extends ReglaDeAlerta
{
    /** La condición SQL (alias: a = acciones, u = usuarios). */
    private const CONDICION = 'a.ip_pais_codigo IS NOT NULL AND a.ip_pais_codigo <> u.pais_codigo';

    /** La misma regla que CONDICION, para una acción ya leída (la tarjeta del timeline marca ip_mismatch). */
    public static function aplica(?string $paisDeLaIp, string $paisDelUsuario): bool
    {
        return $paisDeLaIp !== null && $paisDeLaIp !== $paisDelUsuario;
    }

    public function alerta(int $umbral = 0): array
    {
        $filas = $this->ejecutar(
            'SELECT u.id, u.nombre, u.pais_codigo, COUNT(*) AS cantidad, MAX(a.marca_temporal) AS last_seen
             FROM acciones a JOIN usuarios u ON u.id = a.usuario_id
             WHERE ' . self::CONDICION . '
             GROUP BY u.id, u.nombre, u.pais_codigo
             ORDER BY cantidad DESC, u.id
             LIMIT :limite',
            ['limite' => FormaAlerta::LIMITE_USUARIOS]
        )->fetchAll();

        return FormaAlerta::armar($this->resumen(), $filas, fn (array $f) => ['country' => $f['pais_codigo']]);
    }

    /** Acciones con la IP fuera del país, y de cuántos usuarios distintos. */
    public function resumen(int $umbral = 0): array
    {
        return $this->contar(
            'SELECT COUNT(*) AS total, COUNT(DISTINCT a.usuario_id) AS usuarios
             FROM acciones a JOIN usuarios u ON u.id = a.usuario_id
             WHERE ' . self::CONDICION
        );
    }
}
