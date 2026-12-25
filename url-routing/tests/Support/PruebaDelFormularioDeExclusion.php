<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas de /q/{id}/: su propia base con dos personas, el entorno de cada pedido (un visitante
 * distinto cada vez, para que los topes por hora no se arrastren), la cola vacía y una solicitud válida.
 */
abstract class PruebaDelFormularioDeExclusion extends TestCase
{
    use ConColaDeExclusion;
    use ConPeticiones;

    protected const PREFIJO_DE_LA_BASE = 'url-routing-solicitud-exclusion';
    protected const PERSONA = 1_000_000_001;
    protected const OTRA = 1_000_000_002;
    protected const NO_EXISTE = 1_999_999_999;
    protected const CORREO = 'quien-pide@example.com';

    protected static function sembrar(Database $db): void
    {
        foreach ([self::PERSONA, self::OTRA] as $id) {
            $db->execute('INSERT INTO personas (id, nombres, apellidos) VALUES (?, ?, ?)', [$id, 'Rosa', 'Excluible']);
            Siembra::naceEn1850($db, $id);
        }
    }

    protected function entornoBase(): array
    {
        return ['OWNER_TOKEN' => 'token-del-propietario-0123456789', 'TEST_REMOTE_ADDR' => '198.51.100.20-' . bin2hex(random_bytes(4))];
    }

    /** @return array<string, string> */
    protected function valido(string $token): array
    {
        return ['csrf_token' => $token, 'solicitante' => 'familiar_fallecido', 'motivo' => 'privacidad_personal', 'contacto' => self::CORREO];
    }

    /** @return int how many requests there are */
    protected function cuantas(): int
    {
        return (int)$this->db()->fetchValue('SELECT COUNT(*) FROM exclusion');
    }
}
