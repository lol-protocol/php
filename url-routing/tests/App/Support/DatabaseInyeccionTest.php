<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use Tests\Support\PruebaDeDatabase;

/** Database: un nombre inyectado de columna o de tabla se rechaza, y borrar sin where también. */
final class DatabaseInyeccionTest extends PruebaDeDatabase
{

    public function testInsertRejectsInjectedColumnName(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->insertar('personas', ['nombre) VALUES (1); DROP TABLE personas; --' => 'x']);
    }

    public function testInsertRejectsAColumnNameWithATrailingNewline(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->insertar('personas', ["nombre\n" => 'x']);
    }

    public function testInsertRejectsInjectedTableName(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->insertar('personas; DROP TABLE personas', ['nombre' => 'x']);
    }

    public function testUpdateRejectsInjectedWhereColumn(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->actualizar('personas', ['nombre' => 'x'], ['1=1 OR id' => 1]);
    }

    public function testDeleteRejectsInjectedWhereColumn(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->borrar('personas', ['id = id OR 1' => 1]);
    }

    public function testListArrayKeysAreNotValidColumns(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->insertar('personas', ['x', 'y']);
    }

    public function testDeleteWithoutWhereIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db()->borrar('personas', []);
    }
}
