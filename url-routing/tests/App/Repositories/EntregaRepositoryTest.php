<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\EntregaRepository;
use PHPUnit\Framework\Attributes\DataProvider;

/** Entregas: se da un enlace y una clave y no se guarda ninguno, cada una tiene los suyos, y la clave correcta abre. */
final class EntregaRepositoryTest extends PruebaDeEntregaRepository
{

    #[DataProvider('drivers')]
    public function testItGivesALinkAndAKeyAndStoresNeitherOfThem(string $driver): void
    {
        $db = $this->mundo($driver);

        $e = (new EntregaRepository($db))->crear(self::ELLA, 7, 1_700_000_000);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $e['token']);
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{4}(-[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{4}){2}$/', $e['clave']);
        $this->assertSame(date('Y-m-d H:i:s', 1_700_000_000 + 7 * 86400), $e['vence_en']);
        $guardado = json_encode($db->fetchAll('SELECT * FROM entregas_persona'), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($e['token'], $guardado, 'a leaked table cannot rebuild the link');
        $this->assertStringNotContainsString($e['clave'], $guardado);
        $this->assertStringNotContainsString(str_replace('-', '', $e['clave']), $guardado);
        $this->assertSame(hash('sha256', $e['token']), $db->fetchValue('SELECT token_hash FROM entregas_persona'));
    }

    #[DataProvider('drivers')]
    public function testEveryDeliveryHasItsOwnTokenAndKey(string $driver): void
    {
        $repo = new EntregaRepository($this->mundo($driver));
        $tokens = $claves = [];

        for ($i = 0; $i < 25; $i++) {
            $e = $repo->crear(self::ELLA);
            $tokens[$e['token']] = $claves[$e['clave']] = true;
        }

        $this->assertCount(25, $tokens);
        $this->assertCount(25, $claves);
    }

    #[DataProvider('drivers')]
    public function testItRefusesAPersonaThatDoesNotExistAndAnAbsurdValidity(string $driver): void
    {
        $db = $this->mundo($driver);
        $repo = new EntregaRepository($db);

        foreach ([[6128479777, 7], [self::ELLA, 0], [self::ELLA, 91]] as [$id, $dias]) {
            try {
                $repo->crear($id, $dias);
                $this->fail("{$driver}: {$id} {$dias}");
            } catch (\DomainException) {
            }
        }

        $this->assertSame(0, (int)$db->fetchValue('SELECT COUNT(*) FROM entregas_persona'), 'nothing was stored');
    }

    #[DataProvider('drivers')]
    public function testTheRightKeyOpensItWhateverTheCaseOrTheDashes(string $driver): void
    {
        $repo = new EntregaRepository($this->mundo($driver));
        $e = $repo->crear(self::ELLA);

        $this->assertSame(self::ELLA, $repo->abrir($e['token'], $e['clave']));
        $this->assertSame(self::ELLA, $repo->abrir($e['token'], strtolower($e['clave'])));
        $this->assertSame(self::ELLA, $repo->abrir($e['token'], str_replace('-', ' ', ' ' . $e['clave'] . ' ')));
    }
}
