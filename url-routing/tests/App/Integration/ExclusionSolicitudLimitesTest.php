<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDelFormularioDeExclusion;

/** /q/{id}/ end to end: what keeps the form from being abused (decoy field, per-hour limit, queue limit) and what the reviewer then finds. */
final class ExclusionSolicitudLimitesTest extends PruebaDelFormularioDeExclusion
{
    public function testABotThatFillsTheDecoyFieldGetsTheSameAnswerAndStoresNothing(): void
    {
        $uri = '/q/' . self::PERSONA . '/';
        [$sid, $token] = $this->formulario($uri);

        $this->assertSame(303, $this->pedir($uri, 'POST', ['sitio_web' => 'http://spam'] + $this->valido($token), $sid)[0]);
        $this->assertSame(0, $this->cuantas());
    }

    public function testAVisitorCanOnlySendSomeRequestsPerHour(): void
    {
        $entorno = ['TEST_REMOTE_ADDR' => '198.51.100.21-' . bin2hex(random_bytes(4)), 'EXCLUSION_MAX_POR_HORA' => '2'];
        $enviar = function (int $id) use ($entorno): int {
            [$sid, $token] = $this->formulario("/q/{$id}/");
            return $this->pedir("/q/{$id}/", 'POST', $this->valido($token), $sid, env: $entorno)[0];
        };
        $this->assertSame(303, $enviar(self::PERSONA));
        $this->assertSame(303, $enviar(self::OTRA));
        $this->assertSame(429, $enviar(self::NO_EXISTE), 'the third in the hour, for any id');
        $this->assertSame(2, $this->cuantas());
    }

    public function testTheQueueHasALimitAndItDoesNotDependOnThePersona(): void
    {
        $this->repo()->solicitar('s-una', self::OTRA, 'persona', 'seguridad', 'quien-pide');
        foreach ([self::PERSONA, self::NO_EXISTE] as $id) {
            [$sid, $token] = $this->formulario("/q/{$id}/");
            $this->assertSame(429, $this->pedir("/q/{$id}/", 'POST', $this->valido($token), $sid, env: ['EXCLUSION_MAX_PENDIENTES' => '1'])[0], (string)$id);
        }
        [$sid, $token] = $this->formulario('/q/' . self::PERSONA . '/');
        $this->assertSame(303, $this->pedir('/q/' . self::PERSONA . '/', 'POST', $this->valido($token), $sid, env: ['EXCLUSION_MAX_PENDIENTES' => '2'])[0], 'under the limit');
    }

    public function testTheReviewerFindsTheRequestInTheQueueAndVerifyingItHidesThePersona(): void
    {
        $uri = '/q/' . self::PERSONA . '/';
        [$sid, $token] = $this->formulario($uri);
        $this->assertSame(303, $this->pedir($uri, 'POST', $this->valido($token), $sid)[0]);
        $id = $this->db()->fetchValue('SELECT id FROM exclusion');

        $this->assertSame('pendiente', $this->repo()->find($id)['estado']);
        $this->assertTrue($this->repo()->verificar($id, 'acta vista', 'revisor'));
        $this->assertStringNotContainsString('Rosa', $this->pedir('/' . self::PERSONA . '/')[1], 'now it is hidden');
    }

    public function testWhenTheQueueIsFullTheLogSaysSoWithoutNamingAnyone(): void
    {
        $linea = 'Formulario de exclusión cerrado';
        $log = fn(): string => $this->registro();
        $antes = substr_count($log(), $linea);
        $this->repo()->solicitar('s-una', self::OTRA, 'persona', 'seguridad', 'quien-pide');
        [$sid, $token] = $this->formulario('/q/' . self::PERSONA . '/');

        $this->assertSame(303, $this->pedir('/q/' . self::PERSONA . '/', 'POST', $this->valido($token), $sid, env: ['EXCLUSION_MAX_PENDIENTES' => '5'])[0]);
        $this->assertSame($antes, substr_count($log(), $linea), 'not while there is room');
        $this->assertSame(429, $this->pedir('/q/' . self::NO_EXISTE . '/', 'POST', $this->valido($token), $sid, env: ['EXCLUSION_MAX_PENDIENTES' => '1'])[0]);
        $this->assertSame($antes + 1, substr_count($log(), $linea));
        $this->assertStringNotContainsString((string)self::NO_EXISTE, $log());
    }
}
