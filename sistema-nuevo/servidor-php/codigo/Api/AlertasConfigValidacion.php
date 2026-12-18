<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

use SistemaNuevo\Api\Endpoints\AlertasConfigEndpoint;

/** Valida el cuerpo de POST /api/alerts-config. */
final class AlertasConfigValidacion
{
    /**
     * Valida el cuerpo de POST /api/alerts-config. Devuelve lo que hay que guardar, o el primer error como [código, mensaje]:
     * un tipo equivocado ("umbral": [1,2] valía 1 con (int), "ip_pais": "false" valía true, "alertas": "x" daba un aviso de
     * PHP) se rechaza con un 400 en vez de guardar otra cosa. Un tipo de alerta que no existe se ignora, como antes.
     *
     * @param array<array-key,mixed> $body
     * @return array{fallo: array{string,string}}|array{valores: array{alertas: array<string,bool>, umbral: ?int}}
     */
    public static function validar(array $body): array
    {
        $alertas = [];
        $crudas = $body['alertas'] ?? null;
        if ($crudas !== null) {
            if (!is_array($crudas)) {
                return ['fallo' => ['alertas_invalidas', 'alertas debe ser un objeto {tipo: true|false}']];
            }
            foreach ($crudas as $tipo => $habilitado) {
                if (!in_array($tipo, AlertasConfigEndpoint::TIPOS_VALIDOS, true)) {
                    continue;
                }
                if (!is_bool($habilitado)) {
                    return ['fallo' => ['alertas_invalidas', "alertas.$tipo debe ser true o false"]];
                }
                $alertas[$tipo] = $habilitado;
            }
        }

        $umbral = null;
        $crudo = $body['umbral'] ?? null;
        if ($crudo !== null) {
            if (!is_int($crudo) && !(is_string($crudo) && preg_match('/^-?\d{1,6}$/D', $crudo) === 1)) {
                return ['fallo' => ['umbral_invalido', 'umbral debe ser un entero de 0 a 100']];
            }
            $umbral = max(0, min(100, (int) $crudo)); // fuera de rango se acota, como antes
        }

        return ['valores' => ['alertas' => $alertas, 'umbral' => $umbral]];
    }
}
