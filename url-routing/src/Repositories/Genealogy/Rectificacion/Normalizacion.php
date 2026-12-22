<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Rectificacion;

use App\Support\Nucleo\Tiempo;

/**
 * The value a correction is written as, and the warning when a surname leaves its grupo.
 *
 * Part of App\Repositories\Genealogy\RectificacionRepository (its constants and state): it only holds the methods.
 */
trait Normalizacion
{
    /**
     * The grupo is the surname the pages group her under, and it is not changed here: when the new surnames no longer
     * hold it, the owner is told to look (bin/fusionar.php grupo, or personas.grupo_id by hand).
     */
    private function avisoDelGrupo(mixed $grupoId, string $apellidos): ?string
    {
        if ($grupoId === null) {
            return null;
        }
        $grupo = (string)$this->db->fetchValue('SELECT apellido FROM grupos WHERE id = ?', [(int)$grupoId]);
        $palabras = preg_split('/\s+/u', mb_strtolower($apellidos), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return $grupo !== '' && !in_array(mb_strtolower($grupo), $palabras, true)
            ? "Sigue en el grupo «{$grupo}», que ya no está en sus apellidos: revisa personas.grupo_id."
            : null;
    }

    /** @throws \DomainException when the value is not valid for the field */
    private static function normalizar(string $campo, string $valor): string
    {
        if (!mb_check_encoding($valor, 'UTF-8') || preg_match('/[\p{Cc}\p{Cf}]/u', $valor) === 1) {
            throw new \DomainException('El valor tiene caracteres de control o no es UTF-8.');
        }
        $valor = trim($valor);

        switch ($campo) {
            case 'personas.nombres':
            case 'personas.apellidos':
                if ($valor === '' || mb_strlen($valor) > self::MAX_NOMBRE) {
                    throw new \DomainException("{$campo} lleva de 1 a " . self::MAX_NOMBRE . ' caracteres.');
                }

                return $valor;
            case 'personas.sexo':
                if (!in_array($valor, ['F', 'M', 'X'], true)) {
                    throw new \DomainException('personas.sexo es F, M o X.');
                }

                return $valor;
            case 'sucesos.fecha':
                $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
                if ($fecha === false || $fecha->format('Y-m-d') !== $valor || $valor > Tiempo::dia() || $valor < '1000-01-01') {
                    throw new \DomainException('sucesos.fecha es una fecha AAAA-MM-DD, entre el año 1000 y hoy.');
                }

                return $valor;
            default:
                if ($valor === '' || mb_strlen($valor) > self::MAX_DESCRIPCION) {
                    throw new \DomainException('sucesos.descripcion lleva de 1 a ' . self::MAX_DESCRIPCION . ' caracteres.');
                }

                return $valor;
        }
    }
}
