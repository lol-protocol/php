<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\EntregaRepository;
use PHPUnit\Framework\Attributes\DataProvider;

/** Entregas: revocar termina lo que aún sirve, la ficha cuenta a los parientes sin sus nombres y se borran las vencidas hace tiempo. */
final class EntregaRevocacionRepositoryTest extends PruebaDeEntregaRepository
{

    #[DataProvider('drivers')]
    public function testRevokingEndsWhatStillWorksAndOnlyThat(string $driver): void
    {
        $repo = new EntregaRepository($this->mundo($driver));
        $uno = $repo->crear(self::ELLA);
        $dos = $repo->crear(self::ELLA);
        $otra = $repo->crear(self::HIJO);
        $vieja = $repo->crear(self::ELLA, 1, time() - 5 * 86400);

        $this->assertSame(2, $repo->revocar(self::ELLA), 'the expired one was not counted');
        $this->assertSame(0, $repo->revocar(self::ELLA));
        $this->assertNull($repo->abrir($uno['token'], $uno['clave']));
        $this->assertNull($repo->abrir($dos['token'], $dos['clave']));
        $this->assertSame(self::HIJO, $repo->abrir($otra['token'], $otra['clave']), 'another persona is not affected');
        $this->assertFalse($repo->vigente($vieja['token']));
    }

    #[DataProvider('drivers')]
    public function testWhatItShowsIsHerFichaAndCountsOfHerRelativesNeverTheirNames(string $driver): void
    {
        $repo = new EntregaRepository($this->mundo($driver));

        $c = $repo->contenido(self::ELLA);

        $this->assertSame('Rosa Elena', $c['ficha']['Nombres']);
        $this->assertSame('Quintana Soto', $c['ficha']['Apellidos']);
        $this->assertSame(1, $c['familiares']['hijos']);
        $this->assertSame('Nació en casa', $c['sucesos'][0]['descripcion']);
        $json = json_encode($c, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('Secreto', $json, 'her child\'s surname is the child\'s data');
        $this->assertStringNotContainsString('aportado_por', $json);
        $this->assertStringNotContainsString('grupo_id', $json);
        $this->assertNull($repo->contenido(6128479777), 'a persona that no longer exists has nothing to show');
    }

    #[DataProvider('drivers')]
    public function testErasingTheDeliveriesThatExpiredLongAgoKeepsTheRest(string $driver): void
    {
        $db = $this->mundo($driver);
        $repo = new EntregaRepository($db);
        $ahora = 1_700_000_000;
        $vieja = $repo->crear(self::ELLA, 2, $ahora - 500 * 86400);       // expired about 498 days ago
        $reciente = $repo->crear(self::ELLA, 2, $ahora - 40 * 86400);     // expired 38 days ago
        $viva = $repo->crear(self::ELLA, 90, $ahora - 10 * 86400);        // still works
        $otra = $repo->crear(self::HIJO, 2, $ahora - 800 * 86400);        // another persona's, also old

        $this->assertSame(2, $repo->depurar(12, $ahora), 'the two that expired more than 12 months ago');
        $this->assertSame(0, $repo->depurar(12, $ahora), 'once');

        $restan = array_map('intval', array_column($db->fetchAll('SELECT id FROM entregas_persona ORDER BY id'), 'id'));
        $this->assertSame([$reciente['id'], $viva['id']], $restan);
        $this->assertSame(1, $repo->depurar(1, $ahora), 'a shorter retention reaches the recent one');
        $this->assertSame([$viva['id']], array_map('intval', array_column($db->fetchAll('SELECT id FROM entregas_persona'), 'id')), 'one that still works is never touched, however old');
        $this->assertNotSame($vieja['id'], $otra['id']);
    }
}
