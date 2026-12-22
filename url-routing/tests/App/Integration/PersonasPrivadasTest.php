<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** Personas que solo están en colecciones privadas: Manuel Ruiz Cano (1870-1944) está muerto y solo está en «Borrador de Luis». */
final class PersonasPrivadasTest extends PruebaDePersonasOcultas
{

    public function testAPrivatePersonaPageNamesNobodyAndListsNothing(): void
    {
        foreach (['', '1/', '2/', '3/', '4/'] as $accion) {
            [$codigo, $body] = $this->get(self::GENEALOGIA, self::MANUEL . $accion);

            $this->assertSame(200, $codigo, "persona {$accion}");
            $this->assertStringContainsString('Persona privada', $body);
            $this->assertStringContainsString('colecciones privadas', $body);
            $this->assertStringNotContainsString('Persona viva', $body, 'he is not alive: the page must not say so');
            foreach (self::DATOS_PRIVADOS as $dato) {
                $this->assertStringNotContainsString($dato, $body, "{$dato} on persona {$accion}");
            }
            $this->assertStringNotContainsString('Oviedo', $body);
        }
    }

    public function testTheEventsAndTheRecordOfAPrivatePersonaAreNotFoundByAVisitor(): void
    {
        foreach (['/412000014/', '/412000015/', '/412000016/', '/81372004/', '/81372004/1/'] as $uri) {
            [$codigo, $body] = $this->get(self::GENEALOGIA, $uri);

            $this->assertSame(404, $codigo, $uri);
            $this->assertSame($this->get(self::GENEALOGIA, '/99999999/')[1], $body, "{$uri} must look like a page that does not exist");
        }
    }

    public function testASearchNeverFindsAPrivatePersona(): void
    {
        foreach (['manuel', 'cano', 'persona privada'] as $q) {
            [, $body] = $this->get(self::GENEALOGIA, self::buscar(10, $q));

            $this->assertStringNotContainsString('Manuel', $body, $q);
            $this->assertStringNotContainsString('Persona privada', $body, $q);
        }
    }

    /** His godson's page keeps the link, unnamed: the tree keeps its shape and says nothing about him. */
    public function testAVisiblePersonasPageShowsHimAsAPrivatePersonaOrNotAtAll(): void
    {
        foreach (['', '3/', '4/'] as $accion) {
            [$codigo, $body] = $this->get(self::GENEALOGIA, '/6128473103/' . $accion);

            $this->assertSame(200, $codigo);
            foreach (self::DATOS_PRIVADOS as $dato) {
                $this->assertStringNotContainsString($dato, $body, "{$dato} on Antonio {$accion}");
            }
        }
    }

    public function testTheOwnerSeesAPrivatePersonaWhole(): void
    {
        [$codigo, $body] = $this->getComoPropietario(self::GENEALOGIA, self::MANUEL);

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('Manuel', $body);
        $this->assertStringContainsString('Ruiz Cano', $body);
        $this->assertStringNotContainsString('Persona privada', $body);

        [$codigo, $body] = $this->getComoPropietario(self::GENEALOGIA, '/412000015/');
        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('1944', $body);
    }
}
