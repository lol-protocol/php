<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDelPanelDeExclusion;

/** /x/ end to end: verify, reject and revoke, and what changes nothing. */
final class ExclusionPanelAccionesTest extends PruebaDelPanelDeExclusion
{
    public function testVerifyingHidesThePersonAndRevokingShowsHerAgainAndTheHistoryNamesWhoActed(): void
    {
        $this->pedirUna('s-ciclo');
        $this->assertStringContainsString('Rosa', $this->paginaDeLaPersona());
        [$sid, $token] = $this->formulario(self::PANEL, self::REVISOR);

        $this->pedirUna('s-vigor', self::PERSONA + 1); // another persona: only one request may be open for each
        $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'verificar', 'exclusion' => 's-vigor', 'prueba' => 'Cédula.'], $sid, secreto: self::REVISOR);
        $enVigor = $this->pedir(self::PANEL, secreto: self::REVISOR)[1];
        $this->assertStringContainsString('<h2>En vigor (1)</h2>', $enVigor);
        $this->assertSame(1, substr_count($enVigor, 'name="accion" value="revocar"'), 'one revoke form for the one in force');
        $this->assertSame(1, substr_count($enVigor, 'value="s-vigor"'));
        $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'revocar', 'exclusion' => 's-vigor'], $sid, secreto: self::REVISOR);

        $verificar = $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'verificar', 'exclusion' => 's-ciclo', 'prueba' => "Cédula vista.\nCoincide."], $sid, secreto: self::REVISOR);
        $this->assertSame(303, $verificar[0]);
        $this->assertSame('activa', $this->repo()->find('s-ciclo')['estado']);
        $this->assertStringNotContainsString('Rosa', $this->paginaDeLaPersona(), 'verified: a visitor no longer reads her name');

        $revocar = $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'revocar', 'exclusion' => 's-ciclo'], $sid, secreto: self::OWNER);
        $this->assertSame(303, $revocar[0]);
        $this->assertStringContainsString('Rosa', $this->paginaDeLaPersona(), 'revoked: she shows again');

        // Once verified it is in the «En vigor» list, with its revoke form; once revoked it is on no list.
        $this->assertStringNotContainsString('s-ciclo', $this->pedir(self::PANEL, secreto: self::REVISOR)[1]);
        $this->assertSame(
            [['solicitada', 'quien-pide'], ['verificada', 'revisor'], ['revocada', 'propietario']],
            array_map(static fn(array $e): array => [$e['tipo'], $e['actor']], $this->repo()->eventos('s-ciclo'))
        );
    }

    public function testBlockingHidesThePersonOnlyWhileTheRequestWaits(): void
    {
        $this->pedirUna('s-bloqueo');
        [$sid, $token] = $this->formulario(self::PANEL, self::REVISOR);
        $hacer = fn(string $accion, array $mas): int => $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => $accion, 'exclusion' => 's-bloqueo'] + $mas, $sid, secreto: self::REVISOR)[0];

        $this->assertSame(400, $hacer('bloquear', ['prueba' => ' ']), 'not without checking who asks');
        $this->assertStringContainsString('Rosa', $this->paginaDeLaPersona());
        $this->assertSame(303, $hacer('bloquear', ['prueba' => 'Cédula 1234 vista.']));
        $this->assertStringNotContainsString('Rosa', $this->paginaDeLaPersona());
        $panel = $this->pedir(self::PANEL, secreto: self::REVISOR)[1];
        $this->assertStringNotContainsString('1234', $panel, 'the panel never shows what was seen');
        $this->assertStringNotContainsString('value="bloquear"', $panel, 'it is blocked already');
        $this->assertSame(404, $hacer('bloquear', ['prueba' => 'Otra vez.']));

        $this->assertSame(303, $hacer('rechazar', ['razon' => 'no_corresponde']));
        $this->assertStringContainsString('Rosa', $this->paginaDeLaPersona(), 'decided: the block ends by itself');
    }

    public function testRejectingKeepsTheReasonOfTheListAndHidesNobody(): void
    {
        $this->pedirUna('s-rechazo', contacto: 'quien-pide@example.com');
        $this->assertStringContainsString('quien-pide@example.com', $this->pedir(self::PANEL, secreto: self::REVISOR)[1], 'the reviewer sees whom to answer');
        [$sid, $token] = $this->formulario(self::PANEL, self::REVISOR);

        $r = $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'rechazar', 'exclusion' => 's-rechazo', 'razon' => 'sin_prueba_suficiente'], $sid, secreto: self::REVISOR);

        $this->assertSame(303, $r[0]);
        $fila = $this->repo()->find('s-rechazo');
        $this->assertSame(['rechazada', 'sin_prueba_suficiente'], [$fila['estado'], $fila['razon']]);
        $aviso = $this->pedir(self::PANEL, sid: $sid, secreto: self::REVISOR)[1];
        $this->assertStringContainsString('30 días hábiles', $aviso);
        $this->assertStringContainsString('Respóndele a quien-pide@example.com.', $aviso, 'it left the queue: the notice says whom to answer');
        $this->assertStringNotContainsString('quien-pide@example.com', $this->registro());
    }

    public function testWhatIsNotValidOrNotInTheRightStateChangesNothing(): void
    {
        $this->pedirUna('s-mal');
        [$sid, $token] = $this->formulario(self::PANEL, self::REVISOR);
        $antes = [$this->repo()->find('s-mal'), $this->repo()->eventos('s-mal')];

        $this->assertSame(403, $this->pedir(self::PANEL, 'POST', ['csrf_token' => 'x', 'accion' => 'verificar', 'exclusion' => 's-mal', 'prueba' => 'ok'], $sid, secreto: self::REVISOR)[0], 'wrong CSRF token');
        $this->assertSame(403, $this->pedir(self::PANEL, 'POST', ['accion' => 'verificar', 'exclusion' => 's-mal', 'prueba' => 'ok'], $sid, secreto: self::REVISOR)[0], 'no CSRF token');
        foreach ([
            ['accion' => 'borrar_todo', 'exclusion' => 's-mal'],
            ['accion' => '', 'exclusion' => 's-mal'],
            ['accion' => 'verificar', 'exclusion' => ''],
            ['accion' => 'verificar', 'exclusion' => str_repeat('x', 65), 'prueba' => 'ok'],
            ['accion' => 'verificar', 'exclusion' => 's-mal', 'prueba' => '   '],
            ['accion' => 'verificar', 'exclusion' => 's-mal', 'prueba' => str_repeat('x', 1001)],
            ['accion' => 'rechazar', 'exclusion' => 's-mal', 'razon' => 'No es de esa religión'],
            ['accion' => 'rechazar', 'exclusion' => 's-mal', 'razon' => ''],
        ] as $mal) {
            $this->assertSame(400, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token] + $mal, $sid, secreto: self::REVISOR)[0], json_encode($mal, JSON_THROW_ON_ERROR));
        }
        $this->assertSame(404, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'verificar', 'exclusion' => 'no-existe', 'prueba' => 'ok'], $sid, secreto: self::REVISOR)[0]);
        $this->assertSame(404, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'revocar', 'exclusion' => 's-mal'], $sid, secreto: self::REVISOR)[0], 'revoking one that is not in force');

        $this->assertSame($antes, [$this->repo()->find('s-mal'), $this->repo()->eventos('s-mal')], 'none of the above changed it');
    }
}
