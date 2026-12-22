<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDelPanelDeExclusion;

/** /x/ end to end: the log and the sessions. The log never holds the proof, the person nor a credential. */
final class ExclusionPanelRegistroTest extends PruebaDelPanelDeExclusion
{
    public function testTheLogNamesTheActionAndTheActorButNeverTheProofNorThePerson(): void
    {
        $this->pedirUna('s-log');
        [$sid, $token] = $this->formulario(self::PANEL, self::REVISOR);
        $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'verificar', 'exclusion' => 's-log', 'prueba' => 'Cédula 12345678 de Rosa Excluible'], $sid, secreto: self::REVISOR);

        $log = $this->registro();

        $this->assertStringContainsString('exclusión resuelta', $log);
        $this->assertStringNotContainsString('12345678', $log);
        $this->assertStringNotContainsString('Excluible', $log);
        $this->assertStringNotContainsString((string)self::PERSONA, $log);
    }

    public function testTheReviewersSessionKeepsThemInAndIsNotTheOwners(): void
    {
        $this->pedirUna('s-sesion');
        [$sid] = $this->formulario(self::PANEL, self::REVISOR);

        // With the session and no header: still the reviewer.
        $this->assertSame(200, $this->pedir(self::PANEL, sid: $sid)[0]);
        // But the session never opens what is the owner's.
        $this->assertSame(401, $this->pedir('/0/3/', sid: $sid)[0]);
        // And rotating the reviewer's secret closes it.
        $this->assertSame(401, $this->pedir(self::PANEL, sid: $sid, env: ['REVISOR_TOKEN' => 'otro-token-del-revisor-0123456789'])[0]);
    }

    public function testAWrongCredentialLeavesALineButNeverTheCredentialAndAskingWithoutOneDoesNot(): void
    {
        $log = fn(): string => $this->registro();
        $linea = 'Credencial rechazada en una página privada';
        $antes = substr_count($log(), $linea);

        $this->assertSame(401, $this->pedir(self::PANEL)[0], 'the first ask of a browser, with no credential');
        $this->assertSame($antes, substr_count($log(), $linea), 'it is not a failed attempt');

        $mala = 'intento-fallido-con-este-texto-0123';
        $this->assertSame(401, $this->pedir(self::PANEL, secreto: $mala)[0]);
        $this->assertSame($antes + 1, substr_count($log(), $linea));
        $this->assertStringNotContainsString($mala, $log(), 'never the credential');

        $this->assertSame(401, $this->pedir('/0/3/', secreto: $mala)[0], 'the owner\'s pages too');
        $this->assertSame($antes + 2, substr_count($log(), $linea));
        $this->assertSame(200, $this->pedir(self::PANEL, secreto: self::REVISOR)[0]);
        $this->assertSame($antes + 2, substr_count($log(), $linea), 'a right one leaves nothing');
    }
}
