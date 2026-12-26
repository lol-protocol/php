<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\ConPeticiones;

/**
 * A persona id that was merged into another (persona_alias, bin/fusionar.php) leads to the same page of the
 * persona it became: every page of the persona answers 301 for the old id, and the old id of a persona that
 * never existed is a 404. The Location itself isn't observable here (see Support/request.php): what pins
 * the destination is Tests\App\Routing\ActionCodeTest (the code each page asks the router for) and the
 * 200 of the pages the alias points at.
 */
class PersonaAliasTest extends TestCase
{
    use ConPeticiones;

    private const PREFIJO_DE_LA_BASE = 'url-routing-persona-alias';
    private const TOKEN = 'token-de-prueba-0123456789';
    private const VIEJO = '6128479799';
    private const VIGENTE = '6128473105';

    protected static function sembrar(Database $db): void
    {
        $db->ejecutar('INSERT INTO persona_alias (id, persona_id) VALUES (?, ?)', [self::VIEJO, self::VIGENTE]);
    }

    protected function entornoBase(): array
    {
        return ['OWNER_TOKEN' => self::TOKEN];
    }

    private function estado(string $uri, bool $propietario = false): int
    {
        return $this->pedir($uri, secreto: $propietario ? self::TOKEN : null)[0];
    }

    /** @return array<string, array{string}> */
    public static function paginasPublicas(): array
    {
        return [
            'la persona' => [''],
            'ascendencia' => ['1/'],
            'descendencia' => ['2/'],
            'vínculos' => ['3/'],
            'cronología' => ['4/'],
        ];
    }

    #[DataProvider('paginasPublicas')]
    public function testElIdViejoLlevaALaMismaPaginaDeLaPersonaVigente(string $pagina): void
    {
        $this->assertSame(200, $this->estado('/' . self::VIGENTE . '/' . $pagina), 'the page the alias leads to exists');
        $this->assertSame(301, $this->estado('/' . self::VIEJO . '/' . $pagina), 'the old id redirects');
    }

    public function testLaPaginaDelPropietarioTambienSigueAlAlias(): void
    {
        $this->assertSame(200, $this->estado('/' . self::VIGENTE . '/5/', propietario: true));
        $this->assertSame(301, $this->estado('/' . self::VIEJO . '/5/', propietario: true));
        $this->assertSame(401, $this->estado('/' . self::VIEJO . '/5/'), 'a visitor is asked for the credentials first, as for the live persona');
    }

    public function testUnIdQueNuncaExistioSigueSiendo404(): void
    {
        $this->assertSame(404, $this->estado('/6128479798/'));
        $this->assertSame(404, $this->estado('/6128479798/1/'));
    }
}
