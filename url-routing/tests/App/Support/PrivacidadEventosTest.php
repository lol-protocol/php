<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;

/** Privacidad: un evento es visible para el propietario siempre y para un visitante si nadie en él vive. */
final class PrivacidadEventosTest extends PruebaDePrivacidadSql
{

    public function testAnEventIsVisibleToTheOwnerAlwaysAndToAVisitorWhenNoOneInItLives(): void
    {
        $this->assertSame('TRUE', Privacidad::propietario()->sqlSucesoVisible('e'));

        $sql = Privacidad::publica()->sqlSucesoVisible('e');
        $this->assertStringStartsWith('NOT EXISTS', $sql);
        $this->assertStringContainsString('e_vp.suceso_id = e.id', $sql);
        $this->assertStringContainsString('COALESCE(e_vq.viva', $sql, 'a participant counts as alive by the same rule as everywhere else');
    }

    #[DataProvider('aliasInvalidos')]
    public function testSqlSucesoVisibleRejectsInvalidAliasesToo(string $alias): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Privacidad::publica()->sqlSucesoVisible($alias);
    }

    /** The owner's SQL is the plain columns; a visitor's keeps the year of a hidden event and drops its place. */
    public function testAHiddenEventsPlaceAndDayAreWhatSqlEventoDeTakesAway(): void
    {
        $propietario = Privacidad::propietario();
        $this->assertStringContainsString('SELECT s.fecha FROM sucesos s', $propietario->sqlEventoDe('p', 'nacimiento', 'fecha'));
        $this->assertStringContainsString('SELECT s.lugar_ruta FROM sucesos s', $propietario->sqlEventoDe('p', 'nacimiento', 'lugar_ruta'));
        $this->assertStringNotContainsString('SUBSTR', $propietario->sqlEventoDe('p', 'nacimiento', 'fecha'));

        $visita = Privacidad::publica();
        $this->assertStringContainsString('SELECT SUBSTR(CAST(s.fecha AS TEXT), 1, 4) FROM sucesos s', $visita->sqlEventoDe('p', 'nacimiento', 'fecha'));
        $this->assertStringContainsString('THEN s.lugar_ruta END', $visita->sqlEventoDe('p', 'nacimiento', 'lugar_ruta'));
        $this->assertStringContainsString('THEN l.nombre END', $visita->sqlEventoDe('p', 'nacimiento', 'lugar_nombre'));
    }

    /** Being a parent or a witness at someone's birth or death is not being born or dying. */
    public function testOnlyEventsThePersonaIsThePrincipalOfAreHers(): void
    {
        foreach ([Privacidad::publica(), Privacidad::propietario()] as $privacidad) {
            $this->assertStringContainsString("sp.rol = 'principal'", $privacidad->sqlEventoDe('p', 'defuncion', 'fecha'));
        }
        $this->assertStringContainsString("x_dp.rol = 'principal'", Privacidad::publica()->sqlViva('x'), 'her own death, not one she registered');
    }

    /** A persona is private when she is in some colección and in none that is public. */
    public function testThePrivateExpressionNeedsACollectionAndNoPublicOne(): void
    {
        $sql = Privacidad::publica()->sqlPrivada('x');

        $this->assertStringContainsString('EXISTS (SELECT 1 FROM coleccion_personas x_mp WHERE x_mp.persona_id = x.id)', $sql);
        $this->assertStringContainsString('NOT EXISTS (SELECT 1 FROM coleccion_personas x_pp JOIN colecciones x_pc', $sql);
        $this->assertStringContainsString('x_pc.publica', $sql);
    }
}
