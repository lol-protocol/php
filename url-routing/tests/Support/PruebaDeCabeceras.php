<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Repositories\Genealogy\EntregaRepository;
use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\ServidorDePrueba;

/**
 * Shared setup of the response-header tests: PHP's built-in server with the demo sites, one delivery of each kind and a fresh rate limit per test.
 */
abstract class PruebaDeCabeceras extends TestCase
{
    use ServidorDePrueba;

    protected const GENEALOGIA = 'tudominio.local';

    protected const POS = 'contrastocolor.local';

    protected const TOKEN = 'token-de-prueba-0123456789';

    /** Headers that legitimately differ between two requests to the same page. */
    protected const VARIABLES = ['date', 'set-cookie'];

    /** @var array{vigente: string, vencida: string, revocada: string} the token of each delivery made in setUpBeforeClass() */
    protected static array $entregas = ['vigente' => '', 'vencida' => '', 'revocada' => ''];

    public static function setUpBeforeClass(): void
    {
        self::servidorIniciar('headers', ['OWNER_TOKEN' => self::TOKEN, 'URL_LOG_DIR' => '{dir}/urls'], static function (string $dir): void {
            // 582399 was a duplicate of the grupo García (582317), merged into it (bin/fusionar.php grupo).
            (new Database('sqlite:' . $dir . '/genealogy.sqlite'))->ejecutar('INSERT INTO grupo_alias (id, grupo_id) VALUES (582399, 582317)');
            // 130 surnames «Zeta001»…«Zeta130»: three pages of a listing (50 per page).
            $pdo = (new Database('sqlite:' . $dir . '/genealogy.sqlite'))->pdo();
            $pdo->beginTransaction();
            $grupo = $pdo->prepare('INSERT INTO grupos (id, apellido) VALUES (?, ?)');
            for ($i = 1; $i <= 130; $i++) {
                $grupo->execute([600000 + $i, 'Zeta' . str_pad((string)$i, 3, '0', STR_PAD_LEFT)]);
            }
            $pdo->commit();

            // Three deliveries with a key of the same persona (EntregaRepository): one alive, one that expired and one revoked.
            $entregas = new EntregaRepository(new Database('sqlite:' . $dir . '/genealogy.sqlite'));
            self::$entregas['vigente'] = $entregas->crear(6128473105)['token'];
            self::$entregas['vencida'] = $entregas->crear(6128473105, 1, time() - 5 * 86400)['token'];
            self::$entregas['revocada'] = $entregas->crear(6128473101)['token'];
            $entregas->revocar(6128473101);

            // One persona whose page changed on a known day (the rest have no date).
            (new Database('sqlite:' . $dir . '/genealogy.sqlite'))->ejecutar("UPDATE personas SET actualizado_en = '2026-03-04 10:11:12' WHERE id = 6128473101");
        });
    }

    /**
     * Every request in this class comes from 127.0.0.1, and the limiter allows 100 a minute per IP: the whole class
     * makes more than that, so each test starts with a fresh allowance (only the limiter's own files go).
     */
    protected function setUp(): void
    {
        self::reiniciarLimitador();
    }

    public static function tearDownAfterClass(): void
    {
        self::servidorDetener();
    }
}
