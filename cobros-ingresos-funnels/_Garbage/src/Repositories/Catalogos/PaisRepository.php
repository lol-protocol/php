<?php

declare(strict_types=1);

namespace App\Repositories\Catalogos;

/** Un metodo de PaisRepository. */
trait RetiradoDePaisRepository
{
    /**
     * true si $codigo es el codigo de un pais del catalogo (el formulario solo ofrece esos).
     *
     * @deprecated Sin usos en src/ (visto el 2026-12-23): el alta valida el pais con mayoriaDeEdad(), que devuelve null si no existe.
     */
    public function existe(string $codigo): bool
    {
        $stmt = $this->db->prepare('SELECT EXISTS (SELECT 1 FROM paises WHERE codigo = :codigo)');
        $stmt->execute([':codigo' => $codigo]);

        return (bool) $stmt->fetchColumn();
    }
}
