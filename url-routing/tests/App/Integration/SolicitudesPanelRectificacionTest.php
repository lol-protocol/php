<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDelPanelDeSolicitudes;

/**
 * /0/4/ end to end: simulating a correction (rectificar without --confirmar) says what it would do and changes nothing.
 */
class SolicitudesPanelRectificacionTest extends PruebaDelPanelDeSolicitudes
{
    public function testSimulatingACorrectionSaysWhatItWouldDoAndChangesNothing(): void
    {
        [$persona, $apellidos] = $this->persona();
        $n = $this->repo()->crear($persona, 'rectificacion', 'x', 'pide@example.com');
        [$sid, $token] = $this->formulario(self::PANEL, self::TOKEN);
        $db = $this->db();
        $correcciones = (int)$db->fetchValue('SELECT COUNT(*) FROM rectificaciones_persona');
        $post = ['csrf_token' => $token, 'accion' => 'simular', 'solicitud' => (string)$n, 'campo' => 'personas.apellidos', 'valor' => 'Apellido Nuevo Simulado'];

        $this->assertSame(401, $this->pedir(self::PANEL, 'POST', $post)[0]);
        $this->assertSame(403, $this->pedir(self::PANEL, 'POST', ['csrf_token' => 'x'] + $post, $sid, self::TOKEN)[0]);
        [$codigo, $cuerpo] = $this->pedir(self::PANEL, 'POST', $post, $sid, self::TOKEN);

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString("Se corregiría <code>personas.apellidos</code> de la persona {$persona}", $cuerpo);
        $this->assertMatchesRegularExpression('/(No cambia|CAMBIA) lo que ve un visitante/', $cuerpo, 'what a visitor would see');
        $this->assertStringContainsString('Nada cambió', $cuerpo);
        $this->assertStringContainsString('--confirmar', $cuerpo, 'doing it is the command, not this page');
        $this->assertSame($apellidos, (string)$db->fetchValue('SELECT apellidos FROM personas WHERE id = ?', [$persona]), 'the persona was not touched');
        $this->assertSame($correcciones, (int)$db->fetchValue('SELECT COUNT(*) FROM rectificaciones_persona'), 'and no correction was recorded');
        $this->assertSame('pendiente', $this->repo()->ver($n)['estado'], 'the solicitud is still open');
    }

    public function testASimulationThatCannotBeDoneSaysWhyAndEscapesWhatWasTyped(): void
    {
        [$persona, $apellidos] = $this->persona();
        $n = $this->repo()->crear($persona, 'rectificacion', 'x', 'pide@example.com');
        [$sid, $token] = $this->formulario(self::PANEL, self::TOKEN);
        $post = ['csrf_token' => $token, 'accion' => 'simular', 'solicitud' => (string)$n, 'campo' => 'personas.apellidos', 'valor' => 'x'];

        $casos = [
            [['campo' => 'personas.padre_id', 'valor' => '1'], 'no se corrige con este comando'],
            [['campo' => '<script>alert(1)</script>', 'valor' => 'x'], 'no se corrige con este comando'],
            [['campo' => 'sucesos.fecha', 'valor' => '1990-01-01'], 'falta --suceso'],
            [['campo' => 'personas.sexo', 'valor' => 'Q'], 'personas.sexo es F, M o X'],
            [['suceso' => 'abc'], 'El suceso es un número'],
        ];
        foreach ($casos as [$cambio, $dice]) {
            [$codigo, $cuerpo] = $this->pedir(self::PANEL, 'POST', $cambio + $post, $sid, self::TOKEN);
            $this->assertSame(422, $codigo, json_encode($cambio, JSON_THROW_ON_ERROR));
            $this->assertStringContainsString($dice, $cuerpo);
            $this->assertStringNotContainsString('<script>alert(1)</script>', $cuerpo, 'what was typed is escaped');
        }
        $this->assertSame($apellidos, (string)($this->db())->fetchValue('SELECT apellidos FROM personas WHERE id = ?', [$persona]));
    }
}
