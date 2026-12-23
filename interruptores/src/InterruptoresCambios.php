<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Los dos cambios que escriben el estado: `cambiar()` (uno) y `aplicar()` (varios a la vez). */
trait InterruptoresCambios
{
    /**
     * Enciende o apaga una ref y guarda el estado.
     *
     * @throws UnknownInterruptor si la ref no existe.
     * @throws DependenciaRota si el cambio dejaría algo roto.
     */
    public function cambiar(string $ref, bool $encendido, string $quien = 'sistema'): void
    {
        $this->partir($ref);
        // Todo el cambio (validar, escribir y anotar) va con el estado bloqueado:
        // dos cambios a la vez no se pisan ni se saltan una dependencia.
        Archivos::conBloqueo($this->rutaEstado, 'el estado', function () use ($ref, $encendido, $quien): void {
            // Con el estado bloqueado nadie más lo cambia: las validaciones usan una sola lectura.
            $this->congelar();
            try {
                $antes = $this->propio($ref);
                $this->validarCambio($ref, $encendido);
                if ($antes === $encendido) {
                    return; // ya estaba así: nada que guardar ni que anotar (igual que aplicar())
                }
                $estado = $this->leerEstado();
                $estado[$ref] = $encendido;
                $this->escribirEstado($estado);
                $this->anotar($ref, $antes, $encendido, $quien);
            } finally {
                $this->descongelar();
            }
        });
    }

    /**
     * Aplica varios cambios a la vez (una escena, el apagado de emergencia, un cambio programado). Se valida el estado
     * final completo, no cada paso: apagar una cadena de dependencias de uno en uno pasaría por estados inválidos.
     * Si el estado final rompería algo (una función encendida sin lo que necesita, o sin su mínimo de opciones),
     * no se guarda nada.
     *
     * @param array<string, bool> $cambios ref => valor nuevo
     * @return array<string, bool> ref => valor anterior, solo de lo que de verdad cambió (vacío si no cambió nada)
     * @throws UnknownInterruptor si alguna ref no existe.
     * @throws DependenciaRota si el estado final no es válido.
     */
    public function aplicar(array $cambios, string $quien = 'sistema', string $motivo = ''): array
    {
        foreach (array_keys($cambios) as $ref) {
            $this->partir((string) $ref);
        }
        return Archivos::conBloqueo($this->rutaEstado, 'el estado', function () use ($cambios, $quien, $motivo): array {
            try {
                $this->descongelar();
                $actual = $this->leerEstadoDelArchivo();
                $nuevo = $actual;
                $antes = [];
                foreach ($cambios as $ref => $valor) {
                    $ref = (string) $ref;
                    $previo = $actual[$ref] ?? $this->valorPorDefecto($ref);
                    if ($previo !== (bool) $valor) {
                        $antes[$ref] = $previo;
                        $nuevo[$ref] = (bool) $valor;
                    }
                }
                if ($antes === []) {
                    return [];
                }
                // El estado final se valida como si ya estuviera guardado.
                $this->congelado = true;
                $this->instantanea = $nuevo;
                $errores = $this->erroresDelEstado();
                if ($errores !== []) {
                    throw new DependenciaRota(implode(' ', $errores));
                }
                $this->escribirEstado($nuevo);
                foreach ($antes as $ref => $previo) {
                    $this->anotar($ref, $previo, $nuevo[$ref], $quien, $motivo);
                }
                return $antes;
            } finally {
                $this->descongelar();
            }
        });
    }
}
