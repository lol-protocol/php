<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDelFormularioDeExclusion;

/**
 * /q/{id}/ with an id that was merged away, and the retention the form promises.
 */
final class ExclusionSolicitudAliasTest extends PruebaDelFormularioDeExclusion
{
    public function testARequestOnAMergedIdIsAboutThePersonaThatStayed(): void
    {
        $viejo = 1_000_000_009;
        $this->db()->execute('INSERT INTO persona_alias (id, persona_id) VALUES (?, ?)', [$viejo, self::PERSONA]);
        $uri = "/q/{$viejo}/";
        [$sid, $token] = $this->formulario($uri);

        $this->assertSame(303, $this->pedir($uri, 'POST', $this->valido($token), $sid)[0]);

        $this->assertSame(self::PERSONA, (int)$this->db()->fetchValue('SELECT persona_id FROM exclusion'));
    }

    public function testTheFormPromisesTheRetentionThatIsApplied(): void
    {
        $this->assertStringContainsString('lo borramos 12 meses después', $this->pedir('/q/' . self::PERSONA . '/')[1]);
        $unMes = $this->pedir('/q/' . self::PERSONA . '/', env: ['SOLICITUD_CONSERVAR_MESES' => '1'])[1];
        $this->assertStringContainsString('lo borramos 1 mes después', $unMes);
    }
}
