<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** bin/persona.php rectificacion y rectificar: qué anotan, qué cambian y cómo fallan. */
final class PersonaRectificacionCliTest extends PruebaDePersonaCli
{

    public function testRectificacionRecordsTheFieldAndSaysNoValueWasKept(): void
    {
        [$codigo, $salida, $error] = $this->correr('rectificacion', (string)self::ELLA, 'personas.apellidos', '--pedido=7');

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertStringContainsString('Anotada la corrección 1: personas.apellidos de la persona ' . self::ELLA, $salida);
        $fila = $this->db->fetchOne('SELECT persona_id, que, pedido_id FROM rectificaciones_persona');
        $this->assertSame([self::ELLA, 'personas.apellidos', 7], [(int)$fila['persona_id'], $fila['que'], (int)$fila['pedido_id']]);
        $this->assertTrue($this->existe(self::ELLA), 'recording a correction changes nothing else');
        $this->assertStringContainsString('personas.apellidos', $this->correr('acceso', (string)self::ELLA)[1]);
    }

    public function testRectificacionNeedsAnIdAndAField(): void
    {
        foreach ([['rectificacion'], ['rectificacion', (string)self::ELLA], ['rectificacion', 'personas.apellidos'],
            ['rectificacion', (string)self::ELLA, 'personas.apellidos', '--confirmar'], ['acceso', (string)self::ELLA, 'personas.apellidos']] as $args) {
            $this->assertSame(2, $this->correr(...$args)[0], implode(' ', $args));
        }
        $this->assertSame(0, (int)$this->db->fetchValue('SELECT COUNT(*) FROM rectificaciones_persona'));
    }

    public function testRectificacionOfAnUnknownPersonaOrFieldExitsWithOne(): void
    {
        foreach ([['6128479777', 'personas.apellidos'], [(string)self::ELLA, 'apellidos']] as $args) {
            [$codigo, $salida, $error] = $this->correr('rectificacion', ...$args);
            $this->assertSame([1, ''], [$codigo, $salida], implode(' ', $args));
            $this->assertNotSame('', $error);
        }
    }

    public function testRectificarWithoutConfirmarShowsWhatWouldHappenAndChangesNothing(): void
    {
        [$codigo, $salida, $error] = $this->correr('rectificar', (string)self::ELLA, 'personas.apellidos=Quintana Pérez');

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertStringContainsString('Se corregiría personas.apellidos de la persona ' . self::ELLA, $salida);
        $this->assertStringContainsString('No cambia lo que ve un visitante', $salida);
        $this->assertStringContainsString('Nada cambió', $salida);
        $this->assertSame('Quintana Soto', $this->db->fetchValue('SELECT apellidos FROM personas WHERE id = ?', [self::ELLA]), 'the setUp surname');
        $this->assertSame(0, (int)$this->db->fetchValue('SELECT COUNT(*) FROM rectificaciones_persona'));
    }

    public function testRectificarConfirmarChangesRecordsAndSaysWhoSeesHer(): void
    {
        [$codigo, $salida, $error] = $this->correr('rectificar', (string)self::ELLA, 'sucesos.fecha=' . date('Y-m-d', strtotime('-20 years')), '--suceso=412979601', '--pedido=7', '--confirmar');

        $this->assertSame([0, ''], [$codigo, $error]);
        $this->assertStringContainsString('Corregido sucesos.fecha de la persona ' . self::ELLA . '. Anotada la corrección 1 (sin el valor).', $salida);
        $this->assertStringContainsString('CAMBIA lo que ve un visitante: la ve visible y ahora oculta', $salida);
        $this->assertStringContainsString('Mira la página como visitante y como propietario.', $salida);
        $this->assertStringNotContainsString(date('Y', strtotime('-20 years')), $salida, 'the value is not echoed');
        $fila = $this->db->fetchOne('SELECT persona_id, que, pedido_id FROM rectificaciones_persona');
        $this->assertSame([self::ELLA, 'sucesos.fecha', 7], [(int)$fila['persona_id'], $fila['que'], (int)$fila['pedido_id']]);
    }

    public function testRectificarValueWithEqualsSignsAndSpacesArrivesWhole(): void
    {
        $this->assertSame(0, $this->correr('rectificar', (string)self::ELLA, 'personas.nombres=Rosa = Elena', '--confirmar')[0]);

        $this->assertSame('Rosa = Elena', $this->db->fetchValue('SELECT nombres FROM personas WHERE id = ?', [self::ELLA]));
    }

    public function testRectificarErrorsExitWithOneOrTwo(): void
    {
        foreach ([
            ['6128479777', 'personas.nombres=X'],
            [(string)self::ELLA, 'personas.padre_id=1'],
            [(string)self::ELLA, 'sucesos.fecha=1850-01-01'],
            [(string)self::ELLA, 'personas.sexo=Z'],
            [(string)self::ELLA, 'personas.nombres=X', '--pedido=99'],
        ] as $args) {
            [$codigo, $salida, $error] = $this->correr('rectificar', ...$args, ...['--confirmar']);
            $this->assertSame([1, ''], [$codigo, $salida], implode(' ', $args));
            $this->assertNotSame('', $error);
        }
        foreach ([['rectificar'], ['rectificar', (string)self::ELLA], ['rectificar', 'personas.nombres=X'], ['rectificar', (string)self::ELLA, 'sin-igual'], ['rectificar', (string)self::ELLA, 'a=b', '--suceso=x']] as $args) {
            $this->assertSame(2, $this->correr(...$args)[0], implode(' ', $args));
        }
        $this->assertSame(0, (int)$this->db->fetchValue('SELECT COUNT(*) FROM rectificaciones_persona'));
        $this->assertSame('Rosa Elena', $this->db->fetchValue('SELECT nombres FROM personas WHERE id = ?', [self::ELLA]));
    }
}
