<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\TestCase;
use Tests\Support\ConPeticiones;
use Tests\Support\Siembra;

/** /{colección}/2/ de extremo a extremo: solo el propietario pone personas en un árbol o las quita. */
final class ColeccionPersonasTest extends TestCase
{
    use ConPeticiones;

    protected const PREFIJO_DE_LA_BASE = 'url-routing-composicion';
    protected const HOST = 'tudominio.local';
    private const TOKEN = 'token-de-prueba-0123456789';
    private const PUBLICA = '/1048293/2/';
    private const PRIVADA = '/1048294/2/';
    private const SUELTA = 6128479777;

    protected function entornoBase(): array
    {
        return ['OWNER_TOKEN' => self::TOKEN];
    }

    private function siembraSuelta(): void
    {
        $this->db()->execute("INSERT INTO personas (id, nombres, apellidos) VALUES (?, 'Suelta', '<b>Prueba</b>')", [self::SUELTA]);
        Siembra::naceEn1850($this->db(), self::SUELTA);
        $this->db()->execute('DELETE FROM coleccion_personas WHERE persona_id = ?', [self::SUELTA]);
    }

    private function cuantas(): int
    {
        return (int)$this->db()->fetchValue('SELECT COUNT(*) FROM coleccion_personas');
    }

    public function testTheOwnerAddsALoosePersonaToAPublicTreeAndRemovesHer(): void
    {
        $this->siembraSuelta();
        $ficha = '/' . self::SUELTA . '/';
        [$sid, $token] = $this->formulario(self::PUBLICA, self::TOKEN);
        $enviar = fn(string $cambio, array $ids): int => $this->pedir(self::PUBLICA, 'POST', ['csrf_token' => $token, 'cambio' => $cambio, 'personas' => $ids], $sid, self::TOKEN)[0];
        $casilla = '<input type="checkbox" name="personas[]" value="' . self::SUELTA . '">';
        $pagina = $this->pedir(self::PUBLICA, secreto: self::TOKEN)[1];
        $this->assertStringContainsString("{$casilla} Suelta &lt;b&gt;Prueba&lt;/b&gt;", $pagina);
        $this->assertStringContainsString('Esta colección es pública', $pagina);
        $this->assertStringNotContainsString('Suelta', $this->pedir($ficha)[1]);

        $this->assertSame(303, $enviar('agregar', [self::SUELTA, self::SUELTA, 'x', '6128470000']));
        $this->assertStringContainsString('Suelta', $this->pedir($ficha)[1], 'a visitor sees her now');
        $this->assertStringContainsString('Todas están en alguna colección.', $this->pedir(self::PUBLICA, secreto: self::TOKEN)[1]);
        $this->assertStringContainsString('Personas agregadas: 1.', $this->pedir(self::PUBLICA, sid: $sid, secreto: self::TOKEN)[1]);
        $this->assertSame(303, $enviar('agregar', [self::SUELTA]), 'twice changes nothing');

        $this->assertNull($this->db()->fetchValue('SELECT actualizado_en FROM colecciones WHERE id = 1048293'), 'the description keeps its review');
        $this->assertSame(303, $enviar('quitar', [self::SUELTA]));
        $this->assertStringNotContainsString('Suelta', $this->pedir($ficha)[1]);
        $this->assertSame(1, (int)$this->db()->fetchValue('SELECT COUNT(*) FROM personas WHERE id = ?', [self::SUELTA]), 'her page is not erased');
        $this->assertStringNotContainsString('Suelta', $this->registro());
        $this->assertStringNotContainsString((string)self::SUELTA, $this->registro());
    }

    public function testTheSearchOffersOnlyWhoIsNotInTheTree(): void
    {
        $casilla = static fn(int $id): string => 'value="' . $id . '"> ';
        $partes = explode('<h2>Personas de la colección</h2>', $this->pedir(self::PRIVADA . '?persona=GARCIA', secreto: self::TOKEN)[1]);
        $this->assertStringContainsString($casilla(6128473101), $partes[0], 'José is not in it');
        $this->assertStringNotContainsString($casilla(6128473105), $partes[0], 'Juan already is');
        $this->assertStringContainsString($casilla(6128473105), $partes[1]);
        $this->assertStringContainsString('Nadie más coincide.', $this->pedir(self::PRIVADA . '?persona=zzz', secreto: self::TOKEN)[1]);
        $this->assertSame(200, $this->pedir(self::PRIVADA . '?persona=%FF', secreto: self::TOKEN)[0]);
        $this->assertSame(200, $this->pedir(self::PRIVADA . '?persona[]=x', secreto: self::TOKEN)[0]);
    }

    public function testNobodyElseChangesWhoIsInATree(): void
    {
        $antes = $this->cuantas();
        $datos = ['cambio' => 'quitar', 'personas' => ['6128473105']];
        $this->assertSame(404, $this->pedir(self::PRIVADA, 'POST', $datos)[0]);
        $this->assertSame(404, $this->pedir(self::PRIVADA . '?persona=garcia')[0]);
        $this->assertSame(401, $this->pedir(self::PUBLICA, 'POST', $datos)[0]);

        [$sid, $token] = $this->formulario(self::PRIVADA, self::TOKEN);
        $enviar = fn(array $datos): int => $this->pedir(self::PRIVADA, 'POST', $datos, $sid, self::TOKEN)[0];
        $this->assertSame(403, $enviar($datos), 'no token');
        $this->assertSame(400, $enviar(['csrf_token' => $token, 'cambio' => 'borrar'] + $datos));
        $this->assertSame(303, $enviar(['csrf_token' => $token, 'cambio' => 'quitar']), 'nobody ticked');
        $this->assertSame(303, $enviar(['csrf_token' => $token, 'cambio' => 'quitar', 'personas' => '6128473105']), 'not a list');
        $this->assertSame($antes, $this->cuantas());
    }
}
