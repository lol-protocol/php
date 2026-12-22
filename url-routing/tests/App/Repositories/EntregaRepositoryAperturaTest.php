<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\EntregaRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeEntregaRepository;

/**
 * Opening a delivery: the key, the attempts, the number of views and the expiry.
 */
class EntregaRepositoryAperturaTest extends PruebaDeEntregaRepository
{
    #[DataProvider('drivers')]
    public function testTheRightKeyOpensItWhateverTheCaseOrTheDashes(string $driver): void
    {
        $repo = new EntregaRepository($this->mundo($driver));
        $e = $repo->crear(self::ELLA);

        $this->assertSame(self::ELLA, $repo->abrir($e['token'], $e['clave']));
        $this->assertSame(self::ELLA, $repo->abrir($e['token'], strtolower($e['clave'])));
        $this->assertSame(self::ELLA, $repo->abrir($e['token'], str_replace('-', ' ', ' ' . $e['clave'] . ' ')));
    }

    #[DataProvider('drivers')]
    public function testAWrongKeyIsCountedAndTheFifthLocksTheLinkEvenForTheRightKey(string $driver): void
    {
        $repo = new EntregaRepository($this->mundo($driver));
        $e = $repo->crear(self::ELLA);

        for ($i = 1; $i <= EntregaRepository::MAX_INTENTOS; $i++) {
            $this->assertTrue($repo->vigente($e['token']), "attempt {$i}");
            $this->assertSame('clave', $repo->abrir($e['token'], 'AAAA-AAAA-AAA' . $i));
        }

        $this->assertFalse($repo->vigente($e['token']), 'locked');
        $this->assertNull($repo->abrir($e['token'], $e['clave']), 'the right key no longer helps: whoever guessed cannot keep trying');
    }

    #[DataProvider('drivers')]
    public function testTheRightKeyGivesTheAttemptsBack(string $driver): void
    {
        $repo = new EntregaRepository($this->mundo($driver));
        $e = $repo->crear(self::ELLA);
        for ($i = 0; $i < EntregaRepository::MAX_INTENTOS - 1; $i++) {
            $repo->abrir($e['token'], 'ZZZZ-ZZZZ-ZZZZ');
        }

        $this->assertSame(self::ELLA, $repo->abrir($e['token'], $e['clave']));
        $this->assertSame('clave', $repo->abrir($e['token'], 'ZZZZ-ZZZZ-ZZZZ'));
        $this->assertTrue($repo->vigente($e['token']), 'the person who made typos is not locked out by them');
    }

    #[DataProvider('drivers')]
    public function testItOpensAFewTimesAndThenStopsExisting(string $driver): void
    {
        $repo = new EntregaRepository($this->mundo($driver));
        $e = $repo->crear(self::ELLA);

        for ($i = 0; $i < EntregaRepository::MAX_VISTAS; $i++) {
            $this->assertSame(self::ELLA, $repo->abrir($e['token'], $e['clave']), "opening {$i}");
        }

        $this->assertFalse($repo->vigente($e['token']));
        $this->assertNull($repo->abrir($e['token'], $e['clave']));
    }

    #[DataProvider('drivers')]
    public function testItStopsExistingWhenItExpiresAndALinkMadeUpNeverExisted(string $driver): void
    {
        $repo = new EntregaRepository($this->mundo($driver));
        $e = $repo->crear(self::ELLA, 2, 1_700_000_000);

        $this->assertTrue($repo->vigente($e['token'], 1_700_000_000 + 86400));
        $this->assertSame(self::ELLA, $repo->abrir($e['token'], $e['clave'], 1_700_000_000 + 86400));
        $this->assertFalse($repo->vigente($e['token'], 1_700_000_000 + 2 * 86400), 'at the exact moment it expires');
        $this->assertNull($repo->abrir($e['token'], $e['clave'], 1_700_000_000 + 3 * 86400));
        $this->assertNull($repo->abrir(str_repeat('a', 64), 'AAAA-AAAA-AAAA'));
        $this->assertFalse($repo->vigente(str_repeat('a', 64)));
    }
}
