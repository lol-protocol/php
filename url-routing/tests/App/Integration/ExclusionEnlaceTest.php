<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDelFormularioDeExclusion;

/**
 * El enlace al formulario de exclusión (/q/{id}/) en el pie de las páginas de persona: sale igual en todas las que
 * existen, excluidas o no, para que su presencia no delate cuáles lo están. No sale en una página que no existe ni
 * para el propietario (él decide desde /x/).
 */
final class ExclusionEnlaceTest extends PruebaDelFormularioDeExclusion
{
    private function enlace(int $persona): string
    {
        return 'href="/q/' . $persona . '/"';
    }

    public function testEveryPersonaPageLinksToTheFormWhetherOrNotSheIsExcluded(): void
    {
        $this->repo()->solicitar('s-enlace', self::OTRA, 'familiar_fallecido', 'privacidad_personal', 'formulario');
        $this->repo()->verificar('s-enlace', 'Acta vista.', 'revisor');

        [$codigoLibre, $libre] = $this->pedir('/' . self::PERSONA . '/');
        [$codigoExcluida, $excluida] = $this->pedir('/' . self::OTRA . '/');

        $this->assertSame(200, $codigoLibre);
        $this->assertSame(200, $codigoExcluida, 'an excluded persona answers like any hidden one');
        $this->assertStringContainsString($this->enlace(self::PERSONA), $libre);
        $this->assertStringContainsString($this->enlace(self::OTRA), $excluida);
        $this->assertStringNotContainsString('Excluible', $excluida, 'she is hidden, and the link says nothing about it');
        $this->assertStringContainsString('Pedir que no se muestre esta persona', $libre);
    }

    public function testThereIsNoLinkOnAPageThatDoesNotExistOrForTheOwner(): void
    {
        [$codigo, $cuerpo] = $this->pedir('/' . self::NO_EXISTE . '/');
        $this->assertSame(404, $codigo);
        $this->assertStringNotContainsString('href="/q/', $cuerpo);

        [, $delPropietario] = $this->pedir('/' . self::PERSONA . '/', secreto: 'token-del-propietario-0123456789');
        $this->assertStringNotContainsString('href="/q/', $delPropietario);
    }

    public function testOnlyPersonaPagesCarryIt(): void
    {
        $this->assertStringNotContainsString('href="/q/', $this->pedir('/')[1], 'not the home page');
    }
}
