<?php

declare(strict_types=1);

namespace SistemaNuevo\Datos;

use PDO;

final class AlmacenConfiguracion extends Almacen
{
    public function obtener(string $clave): ?string
    {
        return $this->valor('SELECT valor FROM configuracion_alertas WHERE clave = ?', [$clave]);
    }

    public function guardar(string $clave, string $valor): void
    {
        $this->guardarVarias([$clave => $valor]);
    }

    /**
     * Guarda varias claves en una sola sentencia: o quedan todas o ninguna, sin una configuración a medias si algo falla.
     *
     * @param array<string,string> $valores clave => valor
     */
    public function guardarVarias(array $valores): void
    {
        if ($valores === []) {
            return;
        }
        $parametros = [];
        foreach ($valores as $clave => $valor) {
            array_push($parametros, (string) $clave, $valor);
        }
        $this->ejecutar(
            'INSERT INTO configuracion_alertas (clave, valor) VALUES ' . implode(', ', array_fill(0, count($valores), '(?, ?)')) . '
             ON CONFLICT (clave) DO UPDATE SET valor = EXCLUDED.valor',
            $parametros
        );
    }

    /** @return array<string,string> clave => valor de cada configuración guardada */
    public function obtenerTodos(): array
    {
        $stmt = $this->pdo->query('SELECT clave, valor FROM configuracion_alertas ORDER BY clave');
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function esAlertaHabilitada(string $tipo): bool
    {
        $clave = 'alerta_' . $tipo;
        $valor = $this->obtener($clave);
        return $valor === 'true' || $valor === null; // Por defecto true si no existe
    }

    public function obtenerUmbral(): int
    {
        $valor = $this->obtener('umbral_sensibilidad');
        // OJO: NO usar "$valor ? ... : 50" -- el string "0" es falsy en PHP,
        // así que una sensibilidad guardada en 0 terminaría leyéndose como 50.
        return $valor !== null ? (int)$valor : 50;
    }
}
