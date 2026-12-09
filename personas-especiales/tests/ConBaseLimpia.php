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
}
