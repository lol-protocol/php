<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\TestCase;
use Tests\Support\ConPeticiones;

/** /{colección}/2/ de extremo a extremo: el propietario cambia el nombre y la descripción, y un visitante no lee lo que nadie revisó. */
final class ColeccionTextosTest extends TestCase
{
    use ConPeticiones;

    protected const PREFIJO_DE_LA_BASE = 'url-routing-textos';
    protected const HOST = 'tudominio.local';
    private const TOKEN = 'token-de-prueba-0123456789';
    private const FICHA = '/1048293/';
    private const EDITAR = '/1048293/2/';

    protected function entornoBase(): array
    {
        return ['OWNER_TOKEN' => self::TOKEN];
    }

    /** @return array<string, mixed> */
    private function fila(): array
    {
        return (array)$this->db()->fetchOne('SELECT nombre, descripcion, actualizado_en FROM colecciones WHERE id = 1048293');
    }

    /** @return \Closure(array<string, mixed>): array{int, string} sends the form as the owner */
    private function comoPropietario(): \Closure
    {
        [$sid, $token] = $this->formulario(self::EDITAR, self::TOKEN);

        return fn(array $datos): array => array_slice($this->pedir(self::EDITAR, 'POST', ['csrf_token' => $token] + $datos, $sid, self::TOKEN), 0, 2);
    }

    public function testANewNameShowsAtOnceAndANewDescriptionWaits(): void
    {
        $enviar = $this->comoPropietario();
        $vieja = (string)$this->fila()['descripcion'];
        $this->assertStringContainsString($vieja, $this->pedir(self::FICHA)[1]);

        $this->assertSame(303, $enviar(['nombre' => "  Rama  <b>\nnorte ", 'descripcion' => $vieja])[0]);
        $this->assertSame(['nombre' => 'Rama <b> norte', 'descripcion' => $vieja, 'actualizado_en' => null], $this->fila());
        $visita = $this->pedir(self::FICHA)[1];
        $this->assertStringContainsString('Rama &lt;b&gt; norte', $visita);
        $this->assertStringContainsString($vieja, $visita, 'a new name does not hide what was already read');

        $this->assertSame(303, $enviar(['nombre' => 'Rama norte', 'descripcion' => "Uno\r\ndos zafiros"])[0]);
        $this->assertSame("Uno\ndos zafiros", $this->fila()['descripcion']);
        $this->assertStringNotContainsString('zafiros', $this->pedir(self::FICHA)[1]);
        $this->assertStringContainsString('zafiros', $this->pedir('/0/5/', secreto: self::TOKEN)[1], 'it waits for the owner');

        $this->db()->execute('UPDATE colecciones SET actualizado_en = NULL WHERE id = 1048293');
        $this->assertSame(303, $enviar(['nombre' => 'Rama norte', 'descripcion' => "Uno\r\ndos zafiros"])[0]);
        $this->assertNull($this->fila()['actualizado_en'], 'the line breaks of a browser are not a change');
        $this->assertSame(303, $enviar(['nombre' => 'Rama norte', 'descripcion' => ' '])[0]);
        $this->assertNull($this->fila()['descripcion']);
        $this->assertStringNotContainsString('zafiros', $this->registro());
        $this->assertStringNotContainsString('Rama', $this->registro());
    }

    public function testANameTheFilterMarksIsSavedOnlyWhenThatSameNameIsConfirmed(): void
    {
        $enviar = $this->comoPropietario();
        $antes = $this->fila();
        $malo = ['nombre' => 'Los García, un ladrón', 'descripcion' => (string)$antes['descripcion']];

        [$codigo, $pagina] = $enviar($malo);
        $this->assertSame(422, $codigo);
        $this->assertStringContainsString('El filtro marcó este nombre', $pagina);
        $this->assertStringContainsString('value="Los García, un ladrón"', $pagina, 'what was typed is not lost');
        $this->assertSame(422, $enviar(['nombre_leido' => 'Otro nombre'] + $malo)[0]);
        $this->assertSame($antes, $this->fila());

        $this->assertSame(303, $enviar(['nombre_leido' => $malo['nombre']] + $malo)[0]);
        $this->assertSame($malo['nombre'], $this->fila()['nombre']);
        $this->assertSame(303, $enviar(['descripcion' => 'Fue un ladrón.'] + $malo)[0], 'a name already saved is not asked again, and a description waits anyway');
    }

    public function testWhatIsNotValidOrNotTheOwnersChangesNothing(): void
    {
        $antes = $this->fila();
        $this->assertSame(401, $this->pedir(self::EDITAR, 'POST', ['nombre' => 'Otra'])[0]);
        $this->assertSame(404, $this->pedir('/1048294/2/', 'POST', ['nombre' => 'Otra'])[0]);

        $enviar = $this->comoPropietario();
        foreach ([[], ['nombre' => ' '], ['nombre' => str_repeat('ñ', 201)], ['nombre' => "a\xFF"], ['nombre' => ['x']], ['nombre' => 'Otra', 'descripcion' => str_repeat('a', 5001)]] as $i => $datos) {
            $this->assertSame($i === 0 ? 400 : 422, $enviar($datos)[0], "case {$i}");
        }
        $this->assertSame(403, $this->pedir(self::EDITAR, 'POST', ['nombre' => 'Otra'], secreto: self::TOKEN)[0], 'no token');
        $this->assertSame($antes, $this->fila());
    }
}
