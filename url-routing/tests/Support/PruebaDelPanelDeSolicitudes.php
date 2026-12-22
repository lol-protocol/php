<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Repositories\Genealogy\SolicitudRepository;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas del panel /0/4/ de solicitudes de datos: su propia base (como RetiroTest), el token del
 * propietario, el repositorio y una persona existente.
 */
abstract class PruebaDelPanelDeSolicitudes extends TestCase
{
    use ConPeticiones;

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
