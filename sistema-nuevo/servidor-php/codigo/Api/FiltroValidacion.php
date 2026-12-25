<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

/** Valida el cuerpo de POST /api/filtros. */
final class FiltroValidacion
{
    /**
     * Valida el cuerpo de POST /api/filtros. Devuelve los valores listos para guardar, o el primer error como
     * [código, mensaje]: un tipo equivocado (un arreglo donde va un texto) o un texto más largo que la columna
     * daba un 500 (TypeError, o "value too long" de PostgreSQL) en vez de un 400 con su código.
     *
     * @param array<string,mixed> $body
     * @return array{fallo: array{string,string}}|array{valores: array{scope:string,age_min:?int,age_max:?int,gender:?string,tipo_accion:?string}}
     */
    public static function validar(array $body): array
    {
        $scope = $body['scope'] ?? 'all_countries';
        if (!is_string($scope) || $scope === '' || mb_strlen($scope) > 50) {
            return ['fallo' => ['filtro_scope_invalido', 'el alcance debe ser un texto de hasta 50 caracteres']];
        }
        $edades = [];
        foreach (['age_min', 'age_max'] as $campo) {
            $valor = self::opcional($body, $campo);
            if ($valor === null) {
                $edades[$campo] = null;
            } elseif ((is_int($valor) || (is_string($valor) && preg_match('/^\d{1,3}$/D', $valor) === 1)) && (int) $valor >= 0 && (int) $valor <= 150) {
                $edades[$campo] = (int) $valor;
            } else {
                return ['fallo' => ['filtro_edad_invalida', "$campo debe ser un entero entre 0 y 150"]];
            }
        }
        if ($edades['age_min'] !== null && $edades['age_max'] !== null && $edades['age_min'] > $edades['age_max']) {
            return ['fallo' => ['filtro_edad_invalida', 'age_min no puede ser mayor que age_max']];
        }
        $gender = self::opcional($body, 'gender');
        if ($gender !== null && (!is_string($gender) || !in_array($gender, ['M', 'F', 'O'], true))) {
            return ['fallo' => ['filtro_genero_invalido', 'gender debe ser M, F, O o vacío']];
        }
        $tipo = self::opcional($body, 'tipo_accion');
        if ($tipo !== null && (!is_string($tipo) || mb_strlen($tipo) > 30)) {
            return ['fallo' => ['filtro_tipo_invalido', 'tipo_accion debe ser un texto de hasta 30 caracteres']];
        }

        return ['valores' => ['scope' => $scope, 'age_min' => $edades['age_min'], 'age_max' => $edades['age_max'], 'gender' => $gender, 'tipo_accion' => $tipo]];
    }

    /**
     * Un campo que se puede dejar sin elegir: null si falta o viene vacío.
     *
     * @param array<string,mixed> $body
     */
    private static function opcional(array $body, string $campo): mixed
    {
        $valor = $body[$campo] ?? null;

        return $valor === '' ? null : $valor;
    }
}
