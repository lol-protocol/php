<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDelPanelDeSolicitudes;

/**
 * /0/4/ end to end: the owner reads the solicitudes of data that anyone made at /s/{id}/ and closes each one. Nobody else
 * sees it, and closing gives, changes and erases nothing.
 */
class SolicitudesPanelTest extends PruebaDelPanelDeSolicitudes
{
    public function testNobodyButTheOwnerSeesItNorClosesAnything(): void
    {
        $n = $this->repo()->crear(6128473105, 'acceso', 'Texto privado', 'secreto@example.com');

        [$codigo, $cuerpo] = $this->pedir(self::PANEL);
        $this->assertSame(401, $codigo, 'a visitor is asked for the token');
        $this->assertStringNotContainsString('secreto@example.com', $cuerpo);
        $this->assertStringNotContainsString('Texto privado', $cuerpo);
        $this->assertSame(401, $this->pedir(self::PANEL, 'POST', ['solicitud' => (string)$n, 'decision' => 'atender'])[0]);
        $this->assertSame('pendiente', $this->repo()->ver($n)['estado']);
        $this->assertSame(405, $this->pedir(self::PANEL, 'PUT', secreto: self::TOKEN)[0]);
    }

    public function testTheOwnerReadsEverySolicitudWithTheEmailMaskedAndOneClickAway(): void
    {
        $abierta = $this->repo()->crear(6128473105, 'supresion', 'Que se borre todo lo mío', 'ana.secreta@example.com');
        $cerrada = $this->repo()->crear(6128473106, 'acceso', 'Quiero verlo', 'beto@example.com');
        $this->repo()->cerrar($cerrada, 'atender', 'Resumen mandado');
        $depurada = $this->repo()->crear(6128473105, 'rectificacion', 'Corregir', 'carla@example.com', time() - 800 * 86400);
        $this->repo()->cerrar($depurada, 'rechazar', 'No respondió', time() - 500 * 86400);
        $this->repo()->depurar(12);

        [$codigo, $body] = $this->pedir(self::PANEL, secreto: self::TOKEN);

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString("Solicitud n.º {$abierta} · Pendiente", $body);
        $this->assertStringContainsString('Borrar mis datos', $body, 'the right asked for, in the words of the form');
        $this->assertStringContainsString('Que se borre todo lo mío', $body);
        $this->assertStringContainsString('a***@example.com', $body, 'masked on the line that is always on screen');
        $this->assertMatchesRegularExpression('#<details><summary>Mostrar el correo completo</summary>ana\.secreta@example\.com</details>#', $body);
        $this->assertStringContainsString("php bin/persona.php resumen 6128473105", $body, 'the command to answer it');
        $this->assertStringContainsString("Solicitud n.º {$cerrada} · Atendida", $body);
        $this->assertStringContainsString('Resumen mandado', $body);
        $this->assertStringContainsString("Solicitud n.º {$depurada} · Rechazada", $body);
        $this->assertMatchesRegularExpression('/Datos personales<\/dt><dd>Borrados el \d{4}-\d{2}-\d{2}/', $body);
        $this->assertStringNotContainsString('carla@example.com', $body, 'once erased, it is not there');
        $this->assertStringContainsString('href="/0/4/" aria-current="page"', $body, 'the nav marks this section');
        $this->assertSame(3 * count($this->repo()->pendientes()), substr_count($body, 'name="solicitud"'), 'three forms per pending solicitud (close, delivery, simulation), and none for the closed ones');
    }

    public function testClosingRecordsTheNoteLeavesNothingElseChangedAndNamesNobodyInTheLog(): void
    {
        $n = $this->repo()->crear(6128473105, 'acceso', 'Mi dirección es Calle Falsa 123', 'privado@example.com');
        $personas = (int)($this->db())->fetchValue('SELECT COUNT(*) FROM personas');
        [$sid, $token] = $this->formulario(self::PANEL, self::TOKEN);

        $this->assertSame(403, $this->pedir(self::PANEL, 'POST', ['csrf_token' => 'x', 'solicitud' => (string)$n, 'decision' => 'atender'], $sid, self::TOKEN)[0], 'wrong token');
        foreach ([['solicitud' => 'abc', 'decision' => 'atender'], ['solicitud' => (string)$n, 'decision' => 'borrar_todo'], ['solicitud' => (string)$n, 'decision' => ''], ['solicitud' => (string)$n, 'decision' => 'atender', 'nota' => str_repeat('a', 2001)]] as $mal) {
            $this->assertSame(400, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token] + $mal, $sid, self::TOKEN)[0], json_encode($mal, JSON_THROW_ON_ERROR));
        }
        $this->assertSame(404, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'solicitud' => '999999', 'decision' => 'atender'], $sid, self::TOKEN)[0], 'there is none');
        $this->assertSame('pendiente', $this->repo()->ver($n)['estado'], 'none of the above closed it');

        $this->assertSame(303, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'solicitud' => (string)$n, 'decision' => 'rechazar', 'nota' => 'No se pudo comprobar quién pide'], $sid, self::TOKEN)[0]);

        $fila = $this->repo()->ver($n);
        $this->assertSame(['rechazada', 'No se pudo comprobar quién pide'], [$fila['estado'], $fila['nota']]);
        $this->assertNotNull($fila['cerrada_en']);
        $this->assertSame($personas, (int)($this->db())->fetchValue('SELECT COUNT(*) FROM personas'), 'closing erased nobody');
        $log = $this->registro();
        $this->assertStringContainsString('solicitud de datos cerrada', $log);
        $this->assertStringNotContainsString('privado@example.com', $log);
        $this->assertStringNotContainsString('Calle Falsa', $log);
        $this->assertSame(404, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'solicitud' => (string)$n, 'decision' => 'atender'], $sid, self::TOKEN)[0], 'a closed one is never re-closed: the first answer stays');
        $this->assertSame('rechazada', $this->repo()->ver($n)['estado']);
    }
}
