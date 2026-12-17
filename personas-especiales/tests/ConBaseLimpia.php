<?php

declare(strict_types=1);

namespace Tests;

use PDO;
use PHPUnit\Framework\Attributes\Before;

/**
 * Para las clases que siempre usan la base: `$this->pdo`, conectada y con las migraciones aplicadas, antes de
 * cada prueba. (Las que mezclan pruebas con y sin base, como GestionTest, usan solo PostgresDePrueba y
 * conectan donde la necesitan.)
 */
trait ConBaseLimpia
{
    use PostgresDePrueba;

    private PDO $pdo;

    #[Before]
    protected function conectarALaBase(): void
    {
        $this->pdo = $this->conectar();
    }

    /**
     * Escribe una fila directo en `exclusion`, sin pasar por el código del módulo: para probar lo que la base
     * rechaza o lo que una migración mueve. Se dan solo las columnas que importan; `solicitante` y `motivo`
     * valen `persona` y `otro` si no se dicen, y las dos fechas, ahora. (Lanza PDOException si la base la rechaza.)
     *
     * @param array<string, int|string|null> $campos columna => valor, p. ej. `['id' => 'x', 'persona_id' => 5, 'estado' => 'pendiente']`
     */
    private function insertarCruda(array $campos): void
    {
        $campos += ['solicitante' => 'persona', 'motivo' => 'otro'];
        $columnas = implode(', ', array_keys($campos));
        $marcas = implode(', ', array_map(static fn (string $c): string => ':' . $c, array_keys($campos)));

        $this->pdo->prepare("INSERT INTO exclusion ({$columnas}, creada_en, cambiada_en) VALUES ({$marcas}, now(), now())")
            ->execute($campos);
    }
}
