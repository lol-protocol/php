<?php

declare(strict_types=1);

namespace App\Repositories\Clientes;

use App\Nucleo\Database;
use PDO;

/**
 * Lo que los formularios de alta piden de los clientes para sus desplegables y sugerencias: la lista
 * plana de clientes (con tope), si ese tope deja a alguien afuera y los idiomas ya en uso. Salio de
 * ClienteRepository, que conserva los mismos metodos delegando aca.
 */
final class SelectoresDeCliente
{
    /** Cuantos clientes caben en los desplegables de los formularios de alta (ver clientes()). */
    public const LIMITE = 500;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Lista plana (sin paginar) para poblar el <select> de los formularios de
     * alta: los primeros LIMITE por nombre, mas $incluir (el cliente ya
     * elegido, ej. el de ?cliente_id=) si quedo afuera, para que el formulario
     * pueda mostrarlo seleccionado. Un anonimizado no sale nunca, tampoco asi. Si hay mas clientes que el limite, el resto
     * no aparece: superaElLimite() lo dice para avisarlo.
     */
    public function clientes(?int $incluir = null): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, email FROM clientes
             WHERE id IN (SELECT id FROM clientes WHERE anonimizado_en IS NULL ORDER BY nombre, id LIMIT :limite) OR (id = :incluir AND anonimizado_en IS NULL)
             ORDER BY nombre, id'
        );
        $stmt->bindValue(':limite', self::LIMITE, PDO::PARAM_INT);
        $stmt->bindValue(':incluir', $incluir ?? 0, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Los idiomas que ya tienen clientes, del mas usado al menos: el formulario
     * de alta los sugiere. El idioma es un conjunto abierto (cualquier texto
     * vale), pero el dashboard agrupa por el texto exacto, y sin sugerencias
     * "Ingles", "ingles" e "Inglés" terminaban como tres filas.
     * @return list<string>
     */
    public function idiomas(): array
    {
        return array_values(array_map('strval', $this->db->query(
            'SELECT idioma FROM clientes GROUP BY idioma ORDER BY COUNT(*) DESC, idioma'
        )->fetchAll(PDO::FETCH_COLUMN)));
    }

    /** true si hay mas clientes de los que entran en el desplegable de los formularios de alta. */
    public function superaElLimite(): bool
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM clientes WHERE anonimizado_en IS NULL')->fetchColumn() > self::LIMITE;
    }
}
