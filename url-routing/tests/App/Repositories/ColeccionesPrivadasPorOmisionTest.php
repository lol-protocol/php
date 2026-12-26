<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Support\Datos\Database;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ConMigracionPendiente;
use Tests\Support\TestDatabases;

/** Un árbol nuevo es privado mientras nadie diga lo contrario (migración 023). */
final class ColeccionesPrivadasPorOmisionTest extends PruebaDeGenealogyRepositories
{
    use ConMigracionPendiente;

    #[DataProvider('drivers')]
    public function testATreeSavedWithoutSayingSoIsPrivate(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO colecciones (id, nombre, usuario_id) VALUES (1048295, 'Importada', 1)");
        $repo = new ColeccionRepository($db, Privacidad::propietario());

        $this->assertFalse($repo->find(1048295)['publica']);
        $this->assertSame([], self::ids($repo->buscar('Importada')));

        $repo->fijarPublica(1048295, true);
        $this->assertTrue($repo->find(1048295)['publica']);
        $this->assertSame([1048295], self::ids($repo->buscar('Importada')));
    }

    public function testTheTreesThatWereThereStayAsTheyWere(): void
    {
        $db = $this->baseAntesYDespuesDe('023_colecciones_privadas.sql', static function (Database $db): void {
            $db->ejecutar("INSERT INTO usuarios (id, email, nombre) VALUES (1, 'ana@example.com', 'Ana')");
            $db->ejecutar("INSERT INTO colecciones (id, nombre, usuario_id) VALUES (1048291, 'Sin decir nada', 1)");
            $db->ejecutar("INSERT INTO colecciones (id, nombre, usuario_id, publica) VALUES (1048292, 'Privada', 1, FALSE)");
        });

        $this->assertSame([1048291 => 1, 1048292 => 0], array_map('intval', array_column($db->filas('SELECT id, publica FROM colecciones ORDER BY id'), 'publica', 'id')));
    }
}
