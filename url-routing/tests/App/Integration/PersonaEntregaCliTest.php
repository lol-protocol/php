<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** bin/persona.php entrega y resumen: el enlace y la clave, su revocación y el borrador de la respuesta. */
final class PersonaEntregaCliTest extends PruebaDePersonaCli
{

    public function testEntregaPrintsALinkAndAKeyThatOpenWhatTheyPromise(): void
    {
        [$codigo, $salida, $error] = $this->correr('entrega', (string)self::ELLA, '--dias=3');

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertMatchesRegularExpression('#https://TU-DOMINIO/e/([0-9a-f]{64})/#', $salida);
        $this->assertMatchesRegularExpression('/\b[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}\b/', $salida);
        $this->assertStringContainsString('OTRO medio', $salida);
        $this->assertStringContainsString('comprobar quién pide', $salida);
        preg_match('#/e/([0-9a-f]{64})/#', $salida, $token);
        preg_match('/\b([A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4})\b/', $salida, $clave);
        $this->assertSame(self::ELLA, (new \App\Repositories\Genealogy\EntregaRepository($this->db))->abrir($token[1], $clave[1]), 'what it printed opens it');
        $guardado = json_encode($this->db->fetchAll('SELECT * FROM entregas_persona'), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($token[1], $guardado);
        $this->assertStringNotContainsString($clave[1], $guardado);
    }

    public function testEntregaRevocarEndsThemAndEntregaErrorsExitWithOneOrTwo(): void
    {
        $this->correr('entrega', (string)self::ELLA);
        $this->correr('entrega', (string)self::ELLA);

        $this->assertStringContainsString('Se terminaron 2 entregas vigentes', $this->correr('entrega', (string)self::ELLA, '--revocar')[1]);
        $this->correr('entrega', (string)self::ELLA);
        $this->assertStringContainsString('Se terminó 1 entrega vigente de la persona', $this->correr('entrega', (string)self::ELLA, '--revocar')[1], 'singular: «terminó 1 entrega», no «terminaron 1 entrega»');
        $this->assertStringContainsString('no tenía entregas vigentes', $this->correr('entrega', (string)self::ELLA, '--revocar')[1]);
        [$codigo, $salida, $error] = $this->correr('entrega', '6128479777');
        $this->assertSame([1, ''], [$codigo, $salida]);
        $this->assertStringContainsString('No existe la persona', $error);
        foreach ([['entrega'], ['entrega', (string)self::ELLA, '--confirmar'], ['entrega', (string)self::ELLA, '--dias=2', '--revocar'], ['acceso', (string)self::ELLA, '--revocar'], ['entrega', (string)self::ELLA, '--dias=x']] as $args) {
            $this->assertSame(2, $this->correr(...$args)[0], implode(' ', $args));
        }
        $this->assertSame(3, (int)$this->db->fetchValue('SELECT COUNT(*) FROM entregas_persona'), 'only the three of before; the rest changed nothing');
    }

    public function testResumenPrintsTheDraftAloneOnStdoutAndTheAdviceOnStderr(): void
    {
        [$codigo, $salida, $error] = $this->correr('resumen', (string)self::ELLA);

        $this->assertSame(0, $codigo);
        $this->assertStringStartsWith('El sitio guarda una ficha tuya.', $salida, 'stdout is only the text: to paste or pipe');
        $this->assertStringContainsString('Apareces en 1 suceso (nacimiento: 1).', $salida);
        $this->assertStringContainsString('responde a este correo.', $salida);
        $this->assertStringNotContainsString('Borrador para revisar', $salida);
        $this->assertStringContainsString('Borrador para revisar antes de mandar', $error);
        $this->assertStringContainsString('comprueba antes quién pide', $error);
        $this->assertStringNotContainsString('1850', $salida . $error, 'no date');
        $this->assertStringNotContainsString('Hijo', $salida, 'no relative\'s name');
    }

    public function testResumenOfAPersonaThatDoesNotExistExitsWithOneAndUsageErrorsWithTwo(): void
    {
        [$codigo, $salida, $error] = $this->correr('resumen', '6128479777');
        $this->assertSame([1, ''], [$codigo, $salida]);
        $this->assertStringContainsString('No existe la persona', $error);
        foreach ([['resumen'], ['resumen', (string)self::ELLA, '--confirmar'], ['resumen', (string)self::ELLA, '--dias=2']] as $args) {
            $this->assertSame(2, $this->correr(...$args)[0], implode(' ', $args));
        }
    }
}
