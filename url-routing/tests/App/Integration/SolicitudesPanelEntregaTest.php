<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDelPanelDeSolicitudes;

/**
 * /0/4/ end to end: from a pending solicitud the owner makes a delivery (entrega) for the persona, shown only once.
 */
class SolicitudesPanelEntregaTest extends PruebaDelPanelDeSolicitudes
{
    public function testADeliveryIsMadeForThePersonaOfThePendingSolicitudAndShownOnlyOnce(): void
    {
        [$persona] = $this->persona();
        $n = $this->repo()->crear($persona, 'acceso', 'x', 'pide@example.com');
        [$sid, $token] = $this->formulario(self::PANEL, self::TOKEN);
        $antes = $this->entregas();
        $post = ['csrf_token' => $token, 'accion' => 'entrega', 'solicitud' => (string)$n];

        $this->assertSame(401, $this->pedir(self::PANEL, 'POST', $post)[0], 'a visitor cannot');
        $this->assertSame(403, $this->pedir(self::PANEL, 'POST', ['csrf_token' => 'x'] + $post, $sid, self::TOKEN)[0], 'wrong CSRF token');
        $this->assertSame(404, $this->pedir(self::PANEL, 'POST', ['solicitud' => '999999'] + $post, $sid, self::TOKEN)[0], 'no such solicitud');
        foreach (['0', '91', '-1', 'x', '7.5'] as $dias) {
            $this->assertSame(422, $this->pedir(self::PANEL, 'POST', ['dias' => $dias] + $post, $sid, self::TOKEN)[0], "dias={$dias}");
        }
        $this->assertSame($antes, $this->entregas(), 'none of the above made a delivery');

        [$codigo, $cuerpo] = $this->pedir(self::PANEL, 'POST', ['dias' => '5', 'persona' => '1'] + $post, $sid, self::TOKEN);

        $this->assertSame(200, $codigo);
        $this->assertSame($antes + 1, $this->entregas());
        $this->assertMatchesRegularExpression('#<code>http://' . preg_quote(self::HOST, '#') . '/e/([0-9a-f]{64})/</code>#', $cuerpo, 'the link, complete');
        preg_match('#/e/([0-9a-f]{64})/#', $cuerpo, $enlace);
        preg_match('#Clave \(mándala por <strong>otro</strong> medio\)</dt><dd><code>([^<]+)</code>#', $cuerpo, $clave);
        $this->assertNotEmpty($clave, 'the key is on the page');
        $this->assertStringContainsString('única vez que se muestran', $cuerpo);
        $this->assertStringContainsString("php bin/persona.php entrega {$persona} --revocar", $cuerpo, 'what to do when it goes to the wrong place');

        $repo = new \App\Repositories\Genealogy\EntregaRepository($this->db());
        $this->assertSame($persona, $repo->abrir($enlace[1], $clave[1]), 'it opens, and it is for the persona of the solicitud, not the one typed in the form');
        $log = $this->registro();
        $this->assertStringContainsString('entrega con clave creada desde el panel', $log);
        $this->assertStringNotContainsString($enlace[1], $log, 'the token is never logged');
        $this->assertStringNotContainsString($clave[1], $log, 'nor the key');
        $this->assertStringNotContainsString($enlace[1], $this->pedir(self::PANEL, secreto: self::TOKEN)[1], 'the panel does not show it again');
    }

    public function testADeliveryCannotBeMadeForAClosedSolicitudOrForAPersonaWhoIsGone(): void
    {
        [$persona] = $this->persona();
        $cerrada = $this->repo()->crear($persona, 'acceso', 'x', 'a@example.com');
        $this->repo()->cerrar($cerrada, 'atender', null);
        $fantasma = $this->repo()->crear(6128479999, 'acceso', 'x', 'b@example.com');
        [$sid, $token] = $this->formulario(self::PANEL, self::TOKEN);
        $antes = $this->entregas();

        $this->assertSame(404, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'entrega', 'solicitud' => (string)$cerrada], $sid, self::TOKEN)[0]);
        [$codigo, $cuerpo] = $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'entrega', 'solicitud' => (string)$fantasma], $sid, self::TOKEN);

        $this->assertSame(422, $codigo);
        $this->assertStringContainsString('No existe la persona', $cuerpo);
        $this->assertStringContainsString('No se hizo nada', $cuerpo);
        $this->assertSame($antes, $this->entregas());
    }
}
