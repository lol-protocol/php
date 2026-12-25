<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;

/** Miles de personas, para medir cuánto lee una búsqueda. */
final class CatalogoGrande
{
    /** Adds personas born in 1850 (so nobody hides them), with ids 1000000001 to 1000000000 + $cuantas, in one transaction. */
    public static function poblar(Database $db, int $cuantas): void
    {
        $pdo = $db->pdo();
        $pdo->beginTransaction();
        $persona = $pdo->prepare('INSERT INTO personas (id, nombres, apellidos) VALUES (?, ?, ?)');
        $suceso = $pdo->prepare("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', '1850-05-05')");
        $participa = $pdo->prepare("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')");
        for ($i = 1; $i <= $cuantas; $i++) {
            $persona->execute([1_000_000_000 + $i, sprintf('Nombre%04d', $i), sprintf('Apellido%02d', $i % 7)]);
            $suceso->execute([100_000_000 + $i]);
            $participa->execute([100_000_000 + $i, 1_000_000_000 + $i]);
        }
        $pdo->commit();
        Siembra::enArbolPublico($db);
    }
}
