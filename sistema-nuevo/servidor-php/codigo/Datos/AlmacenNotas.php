<?php

declare(strict_types=1);

namespace SistemaNuevo\Datos;


final class AlmacenNotas extends Almacen
{
    public function guardar(string $accionId, string $texto): void
    {
        $texto = trim($texto);
        if ($texto === '') {
            $this->eliminar($accionId);
            return;
        }

        $this->ejecutar(
            'INSERT INTO notas_acciones (accion_id, texto) VALUES (?, ?)
             ON CONFLICT (accion_id) DO UPDATE SET texto = EXCLUDED.texto',
            [$accionId, $texto]
        );
    }

    public function eliminar(string $accionId): void
    {
        $this->ejecutar('DELETE FROM notas_acciones WHERE accion_id = ?', [$accionId]);
    }

    public function accionExiste(string $accionId): bool
    {
        $stmt = $this->ejecutar('SELECT 1 FROM acciones WHERE id = ?', [$accionId]);
        return $stmt->fetchColumn() !== false;
    }
}
