<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/**
 * Las consultas de dependencia: qué falta para encender algo y qué se rompe al apagarlo.
 * Funciones y opciones se tratan igual; una opción solo se distingue por su `ref` («funcion:opcion»).
 */
trait InterruptoresDependencias
{
    /**
     * Refs que hay que encender antes de encender $ref (y que hoy están apagadas).
     *
     * @return list<string>
     */
    public function faltanParaEncender(string $ref): array
    {
        [$id, $opcion] = $this->partir($ref);
        return array_values(array_filter(
            $this->dependenciasDe($id, $opcion),
            fn (string $dep): bool => !$this->activo($dep),
        ));
    }

    /**
     * Funciones y opciones encendidas que necesitan $ref, y que quedarían rotas si se apaga.
     *
     * @return list<string>
     */
    public function dependientesActivos(string $ref): array
    {
        $this->partir($ref);
        $afectadas = [];
        foreach ($this->todasLasRefs() as $candidata) {
            if (!$this->activo($candidata)) {
                continue;
            }
            [$id, $opcion] = $this->partir($candidata);
            foreach ($this->dependenciasDe($id, $opcion) as $dep) {
                if ($this->afecta($ref, $dep)) {
                    $afectadas[] = $candidata;
                    break;
                }
            }
        }
        return $afectadas;
    }

    /**
     * ¿Apagar $ref deja una dependencia $dep sin efecto? Una dependencia se ve afectada si es la misma ref o, si $ref es
     * una función, cualquiera de sus opciones.
     */
    private function afecta(string $ref, string $dep): bool
    {
        return $dep === $ref || (!str_contains($ref, ':') && str_starts_with($dep, $ref . ':'));
    }
}
