<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Repositories\Genealogy\SolicitudRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\ConPeticiones;

/** Lo común de las pruebas de /0/4/: su propia base, el token del propietario, el repositorio y los datos de una persona y de sus entregas. */
abstract class PruebaDelPanelDeSolicitudes extends TestCase
{
    use ConPeticiones;

    protected const PREFIJO_DE_LA_BASE = 'url-routing-panel-solicitudes';
    protected const HOST = 'tudominio.local';
    protected const TOKEN = 'token-de-prueba-0123456789';
    protected const PANEL = '/0/4/';

    protected function entornoBase(): array
    {
        return ['OWNER_TOKEN' => self::TOKEN];
    }

    protected function repo(): SolicitudRepository
    {
        return new SolicitudRepository($this->db());
    }

    /** @return array{int, string} an existing persona and her surnames */
    protected function persona(): array
    {
        $fila = ($this->db())->fetchOne('SELECT id, apellidos FROM personas ORDER BY id LIMIT 1');
        $this->assertNotNull($fila);

        return [(int)$fila['id'], (string)$fila['apellidos']];
    }

    protected function entregas(): int
    {
        return (int)($this->db())->fetchValue('SELECT COUNT(*) FROM entregas_persona');
    }
}
