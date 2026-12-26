<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\SupresionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Siembra;
use Tests\Support\TestDatabases;

/** El borrador de la respuesta: nombra a una persona visible, cuenta el resto y no delata lo que el sitio oculta. */
final class SupresionBorradorRepositoryTest extends PruebaDeSupresionRepository
{

    #[DataProvider('drivers')]
    public function testTheDraftOfAVisiblePersonaNamesHerAndCountsTheRest(string $driver): void
    {
        $db = $this->mundo($driver);
        Siembra::enArbolPublico($db, self::CONYUGE);
        $texto = (new SupresionRepository($db))->resumenLegible(self::CONYUGE);

        $this->assertStringContainsString('Quien visita el sitio la ve completa, con tu nombre y tus datos: Cónyuge Prueba.', $texto);
        $this->assertStringContainsString('Apareces en 1 suceso (matrimonio: 1).', $texto);
        $this->assertStringContainsString('Ningún registro (actas, documentos) los documenta.', $texto);
        $this->assertStringContainsString('padre no, madre no, 0 hijos o hijas y 1 otro vínculo', $texto);
        $this->assertStringNotContainsString('Quintana', $texto, 'her spouse\'s name is the spouse\'s data');
        $this->assertStringNotContainsString('Rosa', $texto);
    }

    #[DataProvider('drivers')]
    public function testThePersonaAPedidoDeRetiroHidesIsToldTheSameAndTheStateIsCounted(string $driver): void
    {
        $texto = (new SupresionRepository($this->mundo($driver)))->resumenLegible(self::ELLA);

        $this->assertStringContainsString('Quien visita el sitio no ve tu ficha completa', $texto);
        $this->assertStringNotContainsString('Rosa Elena', $texto);
        $this->assertStringContainsString('Apareces en 2 sucesos (matrimonio: 1, nacimiento: 1).', $texto);
        $this->assertStringContainsString('1 registro (acta o documento) los documenta.', $texto);
        $this->assertStringContainsString('1 hijo o hija y 1 otro vínculo', $texto);
        $this->assertStringContainsString('Estás en 1 colección (1 pública y 0 privadas).', $texto);
        $this->assertStringContainsString('Estás en 1 organización.', $texto);
        $this->assertStringContainsString('Hay 1 pedido de retiro sobre tu página (oculto: 1).', $texto);
    }

    #[DataProvider('drivers')]
    public function testTheDraftOfAHiddenPersonaCannotGiveAwayWhatTheSiteHides(string $driver): void
    {
        $db = $this->mundo($driver);
        // a living persona: born 20 years ago, no death, with an event whose text and place would give her away, a record, and a child
        $viva = 6128479650;
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, sexo) VALUES (?, 'Marina', 'Secretísima', 'F')", [$viva]);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, madre_id) VALUES (6128479651, 'Hija', 'Reservada', ?)", [$viva]);
        $nacio = date('Y-m-d', strtotime('-20 years'));
        $db->ejecutar("INSERT INTO sucesos (id, tipo, fecha, lugar_ruta, descripcion) VALUES (412979650, 'nacimiento', ?, 'mx', 'Nació en la clínica Santa Rita')", [$nacio]);
        Siembra::participa($db, 412979650, $viva);
        $db->ejecutar("INSERT INTO registros (id, titulo, tipo, fecha, fuente) VALUES (97960150, 'Acta de nacimiento de Marina Secretísima', 'acta', ?, 'Registro Civil de Tlajomulco')", [$nacio]);
        $db->ejecutar('INSERT INTO registro_sucesos (registro_id, suceso_id) VALUES (97960150, 412979650)');
        $repo = new SupresionRepository($db);

        $texto = $repo->resumenLegible($viva);

        $this->assertStringContainsString('Quien visita el sitio no ve tu ficha completa', $texto);
        $this->assertStringContainsString('Apareces en 1 suceso (nacimiento: 1).', $texto);
        $this->assertStringContainsString('1 hijo o hija', $texto);
        foreach (['Marina', 'Secretísima', 'Reservada', 'Santa Rita', 'Tlajomulco', 'Acta de nacimiento', $nacio, substr($nacio, 0, 4), 'mx'] as $prohibido) {
            $this->assertStringNotContainsString($prohibido, $texto, "«{$prohibido}» is hidden from a visitor: the draft must not say it");
        }
    }

    #[DataProvider('drivers')]
    public function testTheDraftUsesTheSingularAndSaysWhenThereIsNothing(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479660, 'Sola', 'Sin Nada')");

        $texto = (new SupresionRepository($db))->resumenLegible(6128479660);

        $this->assertStringContainsString('No apareces en ningún suceso', $texto);
        $this->assertStringContainsString('Ningún registro (actas, documentos) los documenta.', $texto);
        $this->assertStringContainsString('0 hijos o hijas y 0 otros vínculos', $texto);
        $this->assertStringContainsString('No estás en ninguna colección.', $texto);
        $this->assertStringContainsString('No estás en ninguna organización.', $texto);
        $this->assertStringNotContainsString('pedido de retiro', $texto, 'nothing to say about what does not exist');
        $this->assertNull((new SupresionRepository($db))->resumenLegible(6128479777));
    }
}
