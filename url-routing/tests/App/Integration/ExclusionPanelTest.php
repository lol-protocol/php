<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDelPanelDeExclusion;

/**
 * /x/ end to end: who gets in. Nobody without the right secret sees the queue; the reviewer sees it without who the
 * persona is nor the proof, and is not the owner. Its own database, like SolicitudesPanelTest.
 */
final class ExclusionPanelTest extends PruebaDelPanelDeExclusion
{
    public function testNobodyWithoutTheRightSecretSeesTheQueueNorActsOnIt(): void
    {
        $this->pedirUna('s-privada');

        foreach ([null, 'otro-secreto-0123456789abcdef', substr(self::REVISOR, 0, -1)] as $secreto) {
            $this->assertSame(401, $this->pedir(self::PANEL, secreto: $secreto)[0], (string)$secreto);
            $this->assertSame(401, $this->pedir(self::PANEL, 'POST', ['accion' => 'revocar', 'exclusion' => 's-privada'], null, secreto: $secreto)[0], (string)$secreto);
        }
        $this->assertSame('pendiente', $this->repo()->find('s-privada')['estado']);
        $this->assertSame(405, $this->pedir(self::PANEL, 'PUT', secreto: self::REVISOR)[0]);
    }

    public function testWithNoSecretSetAtAllThePageDoesNotExist(): void
    {
        $this->assertSame(404, $this->pedir(self::PANEL, env: ['OWNER_TOKEN' => '', 'REVISOR_TOKEN' => ''])[0]);
        $this->assertSame(404, $this->pedir(self::PANEL, secreto: self::REVISOR, env: ['OWNER_TOKEN' => '', 'REVISOR_TOKEN' => 'corto'])[0]);
    }

    public function testWithoutAReviewerTokenOnlyTheOwnerReviews(): void
    {
        $env = ['REVISOR_TOKEN' => ''];

        $this->assertSame(401, $this->pedir(self::PANEL, secreto: self::REVISOR, env: $env)[0]);
        $this->assertSame(200, $this->pedir(self::PANEL, secreto: self::OWNER, env: $env)[0]);
    }

    public function testTheReviewerSeesTheQueueButNotWhoThePersonIsNorTheProof(): void
    {
        $this->pedirUna('s-cola');

        [$codigo, $body] = $this->pedir(self::PANEL, secreto: self::REVISOR);

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('s-cola', $body, 'the form carries the id of the request');
        $this->assertStringContainsString('href="/' . self::PERSONA . '/"', $body, 'the persona only as an id and the visitor\'s page');
        $this->assertStringNotContainsString('Rosa', $body);
        $this->assertStringNotContainsString('Excluible', $body);
        $this->assertStringContainsString('Un familiar o heredero', $body);
        $this->assertStringContainsString('quien-pide', $body, 'the history says who did what');
        $this->assertSame(1, preg_match_all('/name="accion" value="verificar"/', $body) ? 1 : 0);
    }

    public function testTheReviewerIsNotTheOwnerAndEntersNothingThatIsTheOwnersAlone(): void
    {
        foreach (['/0/', '/0/3/', '/0/4/', '/0/1/'] as $privada) {
            $this->assertSame(401, $this->pedir($privada, secreto: self::REVISOR)[0], $privada);
        }
        $this->assertSame(200, $this->pedir('/0/3/', secreto: self::OWNER)[0], 'the owner does');
    }
}
