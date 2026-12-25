<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Repositories\Genealogy\SitemapRepository;
use App\Support\Privacidad;

/** Pedidos de retiro de extremo a extremo: el filtro marca el texto sin bloquearlo, lo oculto no se puede denunciar, y el propietario resuelve cada paso. */
final class RetiroResolucionTest extends PruebaDeRetiro
{

    public function testTheFilterMarksTheTextForWhoReviewsAndNeverBlocksIt(): void
    {
        [$sid, $token] = $this->formulario(self::PEDIR);
        $this->assertSame(303, $this->pedir(self::PEDIR, 'POST', ['detalle' => 'Es un hijo de puta y dice que estafó a su familia.'] + $this->pedidoValido($token), $sid)[0], 'stored anyway');
        $marcas = (string)$this->db()->fetchValue('SELECT marcas FROM pedidos_retiro ORDER BY id DESC LIMIT 1');
        $this->assertStringContainsString('insulto', $marcas);
        $this->assertStringContainsString('acusación de delito', $marcas);
        $this->assertStringContainsString('⚠', $this->pedir('/0/3/', secreto: self::TOKEN)[1]);

        $this->assertSame(303, $this->pedir(self::PEDIR, 'POST', ['detalle' => 'La ficha tiene una fecha equivocada.'] + $this->pedidoValido($token), $sid)[0]);
        $this->assertNull($this->db()->fetchValue('SELECT marcas FROM pedidos_retiro ORDER BY id DESC LIMIT 1'), 'a plain complaint has no marks');
    }

    public function testWithoutTheFilterTheComplaintIsStoredAnyway(): void
    {
        [$sid, $token] = $this->formulario(self::PEDIR);
        $sin = ['FILTRO_DIFAMACION_DIR' => self::$dir . '/no-hay-filtro'];
        $this->assertSame(303, $this->pedir(self::PEDIR, 'POST', ['detalle' => 'Es un hijo de puta.'] + $this->pedidoValido($token), $sid, env: $sin)[0]);
        $this->assertNull($this->db()->fetchValue('SELECT marcas FROM pedidos_retiro ORDER BY id DESC LIMIT 1'));
    }

    public function testAPageHiddenForPrivacyCannotBeReportedNorTurnInto410(): void
    {
        // The baptism of Juan (born 1925, no death): a record that would give a living person away.
        $this->assertSame(404, $this->pedir('/81372001/')[0], 'precondition: hidden from visitors');
        $this->assertSame(404, $this->pedir('/r/81372001/')[0], 'no form for it');

        $repo = new \App\Repositories\Genealogy\RetiroRepository($this->db());
        $repo->decidir($repo->crear('registro', 81372001, 'otro', 'x', 'c@example.com'), 'retirar', null);
        $this->assertSame(404, $this->pedir('/81372001/')[0], 'still a 404, not a 410 that confirms it exists');
    }

    public function testAWithdrawnPersonaIsNamedNowhereElseForAVisitor(): void
    {
        $db = $this->db();
        $repo = new \App\Repositories\Genealogy\RetiroRepository($db);
        // José (6128473101) is Antonio's father, and Antonio's ascendencia page lists him by name.
        $antes = $this->pedir('/6128473103/1/')[1];
        $this->assertStringContainsString('José García Álvarez', $antes, 'precondition');

        $numero = $repo->crear('persona', 6128473101, 'familiar', 'x', 'd@example.com');
        $repo->decidir($numero, 'retirar', null);
        $despues = $this->pedir('/6128473103/1/')[1];
        $this->assertStringNotContainsString('José', $despues, 'masked in the tree of his son');
        $this->assertStringContainsString('Persona privada', $despues);
        $this->assertStringNotContainsString('José García Álvarez', $this->pedir('/6128473101/2/')[1] . $this->pedir('/582317/')[1] . $this->pedir('/b/10/')[1]);
        $this->assertSame(410, $this->pedir('/6128473101/')[0]);
        $this->assertStringContainsString('José García Álvarez', $this->pedir('/6128473103/1/', secreto: self::TOKEN)[1], 'the owner still sees him');

        $repo->decidir($numero, 'rechazar', null);
        $this->assertStringContainsString('José García Álvarez', $this->pedir('/6128473103/1/')[1], 'rejected: named again');
    }

    public function testTheOwnerHidesWithdrawsOrRejectsAndEveryStepIsRecorded(): void
    {
        $numero = (new \App\Repositories\Genealogy\RetiroRepository($this->db()))->crear('registro', 81372002, 'terminos', 'Copia un acta ajena.', 'b@example.com');
        $this->assertSame(401, $this->pedir('/0/3/')[0], 'a visitor is asked for the token');

        [$sid, $token] = $this->formulario('/0/3/', self::TOKEN);
        $decidir = fn(string $decision, string $nota = '') => $this->pedir('/0/3/', 'POST',
            ['csrf_token' => $token, 'pedido' => (string)$numero, 'decision' => $decision, 'nota' => $nota], $sid, self::TOKEN)[0];

        $cola = $this->pedir('/0/3/', secreto: self::TOKEN)[1];
        $this->assertStringContainsString('Copia un acta ajena.', $cola);
        $this->assertStringContainsString('llegó hoy', $cola, 'how long a pending pedido has waited');
        $this->assertStringContainsString('b***@example.com', $cola, 'the e-mail is masked on the line that is always on screen');
        $this->assertMatchesRegularExpression('#<details><summary>Mostrar el correo completo</summary>b@example\.com</details>#', $cola, 'and whole one click away');
        $this->assertSame(400, $decidir('borrar'), 'unknown decision');
        $this->assertSame(404, $this->pedir('/0/3/', 'POST', ['csrf_token' => $token, 'pedido' => '999999', 'decision' => 'ocultar'], $sid, self::TOKEN)[0]);

        $this->assertSame(303, $decidir('ocultar', 'Lo reviso.'));
        [$codigo, $body] = $this->pedir('/81372002/');
        $this->assertSame(410, $codigo);
        $this->assertStringContainsString('Página retirada', $body);
        $this->assertStringNotContainsString('Acta', $body);
        $this->assertSame(410, $this->pedir('/81372002/1/')[0], 'its actions too');
        $this->assertSame(200, $this->pedir('/81372002/', secreto: self::TOKEN)[0], 'the owner still sees it');
        $enElSitemap = fn(): array => (new SitemapRepository($this->db(), Privacidad::publica()))->claves('8', 1);
        $this->assertNotContains('81372002', $enElSitemap(), 'out of what a sitemap may list');

        $this->assertSame(303, $decidir('rechazar', 'El acta es pública.'));
        $this->assertSame(200, $this->pedir('/81372002/')[0], 'rejected: shown again');
        $this->assertContains('81372002', $enElSitemap());

        $this->assertSame(303, $decidir('retirar'));
        $this->assertSame(410, $this->pedir('/81372002/')[0]);

        $eventos = $this->db()->fetchAll('SELECT estado, nota FROM pedido_retiro_eventos WHERE pedido_id = ? ORDER BY orden', [$numero]);
        $this->assertSame(['recibido', 'oculto', 'rechazado', 'retirado'], array_column($eventos, 'estado'));
        $this->assertSame([null, 'Lo reviso.', 'El acta es pública.', null], array_column($eventos, 'nota'));
        $this->assertStringContainsString('El acta es pública.', $this->pedir('/0/3/', secreto: self::TOKEN)[1], 'the history is on the owner\'s page');
    }
}
