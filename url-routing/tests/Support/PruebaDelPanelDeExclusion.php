<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas del panel /x/: su propia base con una persona excluible, los dos tokens (propietario y
 * revisor), la cola vacía antes de cada prueba y cómo pedir una exclusión o leer la página de la persona.
 */
abstract class PruebaDelPanelDeExclusion extends TestCase
{
    use ConColaDeExclusion;
    use ConPeticiones;

    protected const PREFIJO_DE_LA_BASE = 'url-routing-panel-exclusion';
    protected const OWNER = 'token-del-propietario-0123456789';
    protected const REVISOR = 'token-del-revisor-0123456789ab';
    protected const PANEL = '/x/';
    protected const PERSONA = 1_000_000_001;

    protected static function sembrar(Database $db): void
    {
        $db->execute('INSERT INTO personas (id, nombres, apellidos) VALUES (?, ?, ?)', [self::PERSONA, 'Rosa', 'Excluible']);
        $db->execute("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', '1850-05-05')", [self::PERSONA - 900_000_000]);
        $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [self::PERSONA - 900_000_000, self::PERSONA]);
    }

    protected function entornoBase(): array
    {
        return ['OWNER_TOKEN' => self::OWNER, 'REVISOR_TOKEN' => self::REVISOR];
    }

    protected function pedirUna(string $id, int $persona = self::PERSONA, ?string $contacto = null): void
    {
        $this->repo()->solicitar($id, $persona, 'familiar_fallecido', 'asociacion_con_familiar', 'quien-pide', contacto: $contacto);
    }

    /** What a visitor reads on the persona's page: the name, or the mask the site puts when it hides her. */
    protected function paginaDeLaPersona(): string
    {
        [$codigo, $body] = $this->pedir('/' . self::PERSONA . '/');
        $this->assertSame(200, $codigo);

        return $body;
    }
}
