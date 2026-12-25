<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** Lo que un visitante no debe ver de las personas que pueden estar vivas: sus páginas, la búsqueda y el GEDCOM. */
final class PersonasVivasPaginasTest extends PruebaDePersonasOcultas
{

    public function testALivingPersonaPageNamesNobodyAndListsNothing(): void
    {
        foreach (['', '1/', '2/', '3/', '4/'] as $accion) {
            [$codigo, $body] = $this->get(self::GENEALOGIA, self::CARLOS . $accion);

            $this->assertSame(200, $codigo, "persona {$accion}");
            $this->assertStringContainsString('Persona viva', $body);
            $this->assertStringContainsString('podrían estar vivas', $body);
            foreach (self::DATOS_DE_VIVAS as $dato) {
                $this->assertStringNotContainsString($dato, $body, "{$dato} on persona {$accion}");
            }
            // Nor who his parents are: that would say who he is.
            $this->assertStringNotContainsString('Antonio', $body);
            $this->assertStringNotContainsString('Guadalajara', $body);
        }
    }

    public function testADeceasedPersonaStillShowsEverythingButItsLivingRelatives(): void
    {
        [, $body] = $this->get(self::GENEALOGIA, '/6128473101/2/');

        $this->assertStringContainsString('Antonio García Fernández', $body);
        $this->assertStringContainsString('Persona viva', $body, 'living descendants stay in the tree, unnamed');
        foreach (self::DATOS_DE_VIVAS as $dato) {
            $this->assertStringNotContainsString($dato, $body, $dato);
        }

        [, $ficha] = $this->get(self::GENEALOGIA, '/6128473103/');
        $this->assertStringContainsString('1898', $ficha);
        $this->assertStringContainsString('Oviedo', $ficha);
    }

    public function testTheSearchNeverFindsLivingPeople(): void
    {
        foreach (['carlos', 'lucía', 'garcía martínez', 'persona viva'] as $q) {
            [, $body] = $this->get(self::GENEALOGIA, self::buscar(10, $q));

            $this->assertStringContainsString('Sin resultados', $body, $q);
            $this->assertStringNotContainsString('Persona viva ', $body, $q);
        }

        [, $todos] = $this->get(self::GENEALOGIA, '/b/10/');
        $this->assertStringContainsString('José García Álvarez', $todos);
        $this->assertStringNotContainsString('Carlos', $todos);
    }

    /** What the file would say to a visitor is in PrivacidadListadosTest; here, that no visitor gets it or is offered it. */
    public function testAVisitorCannotDownloadAPublicTree(): void
    {
        [$codigo, $cuerpo] = $this->getConTokenConfigurado(self::GENEALOGIA, '/1048293/3/');

        $this->assertSame(401, $codigo);
        $this->assertStringNotContainsString(' INDI', $cuerpo);
        $this->assertSame(404, $this->get(self::GENEALOGIA, '/1048293/3/')[0], 'with no OWNER_TOKEN, nobody is the owner');
        $this->assertStringNotContainsString('GEDCOM', $this->get(self::GENEALOGIA, '/1048293/')[1]);
        $this->assertStringContainsString('Exportar GEDCOM', $this->getComoPropietario(self::GENEALOGIA, '/1048293/')[1]);
    }
}
