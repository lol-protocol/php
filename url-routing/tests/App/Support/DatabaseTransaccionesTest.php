<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabases;

/** Transacciones anidadas: la interna se confirma con la externa y, si falla, la externa puede seguir o todo se deshace. */
final class DatabaseTransaccionesTest extends PruebaDeTransacciones
{

    #[DataProvider('drivers')]
    public function testUnaTransaccionDentroDeOtraSeConfirmaConLaExterna(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');

        $devuelto = $db->transaction(function (Database $db): string {
            $this->grupo($db, 100001);
            $interno = $db->transaction(function (Database $db): string {
                $this->grupo($db, 100002);

                return 'interno';
            });
            $this->grupo($db, 100003);

            return "externo+{$interno}";
        });

        $this->assertSame('externo+interno', $devuelto);
        $this->assertSame([100001, 100002, 100003], $this->grupos($db), $driver);
        $this->assertFalse($db->pdo()->inTransaction(), 'the outer one committed');
    }

    #[DataProvider('drivers')]
    public function testSiLaInternaFallaLaExternaPuedeSeguir(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');

        $db->transaction(function (Database $db): void {
            $this->grupo($db, 100001);
            try {
                $db->transaction(function (Database $db): void {
                    $this->grupo($db, 100002);
                    throw new \RuntimeException('falla la interna');
                });
                $this->fail('the inner exception must reach the outer work');
            } catch (\RuntimeException $e) {
                $this->assertSame('falla la interna', $e->getMessage());
            }
            $this->grupo($db, 100003);
        });

        $this->assertSame([100001, 100003], $this->grupos($db), "{$driver}: only the inner one's rows are undone");
    }

    #[DataProvider('drivers')]
    public function testSiLaInternaFallaYNadieLaAtrapaTodoSeDeshaceYLlegaElErrorOriginal(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');

        try {
            $db->transaction(function (Database $db): void {
                $this->grupo($db, 100001);
                $db->transaction(function (Database $db): void {
                    $this->grupo($db, 100002);
                    throw new \DomainException('original');
                });
            });
            $this->fail('the exception must reach the caller');
        } catch (\DomainException $e) {
            $this->assertSame('original', $e->getMessage());
        }

        $this->assertSame([], $this->grupos($db), $driver);
        $this->assertFalse($db->pdo()->inTransaction());
    }

    #[DataProvider('drivers')]
    public function testSiLaExternaFallaDespuesDeLaInternaTambienSeDeshaceLaInterna(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');

        try {
            $db->transaction(function (Database $db): void {
                $db->transaction(fn(Database $db) => $this->grupo($db, 100001));
                throw new \LogicException('falla la externa');
            });
            $this->fail('the exception must reach the caller');
        } catch (\LogicException) {
        }

        $this->assertSame([], $this->grupos($db), $driver);
    }
}
