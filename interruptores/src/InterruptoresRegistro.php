<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** El registro de cambios (var/cambios.jsonl): quién cambió qué y cuándo. */
trait InterruptoresRegistro
{
    /**
     * Cambios recientes, el más nuevo primero.
     *
     * @return list<array{ts: string, quien: string, ref: string, antes: bool, despues: bool}>
     */
    public function historial(int $max = 50): array
    {
        $salida = [];
        foreach ($this->registroCambios()->ultimas($max) as $e) {
            if (isset($e['ts'], $e['quien'], $e['ref'], $e['antes'], $e['despues'])) {
                $salida[] = $e;
            }
        }
        return $salida;
    }

    /** Añade un cambio al registro (el estado ya está bloqueado por cambiar() o aplicar()). */
    private function anotar(string $ref, bool $antes, bool $despues, string $quien, string $motivo = ''): void
    {
        $evento = [
            'ts' => Tiempo::iso(),
            'quien' => Archivos::limpiarTexto($quien, Archivos::LARGO_QUIEN),
            'ref' => $ref,
            'antes' => $antes,
            'despues' => $despues,
        ];
        if ($motivo !== '') {
            $evento['motivo'] = Archivos::limpiarTexto($motivo, Archivos::LARGO_MOTIVO);
        }
        $this->registroCambios()->anotar($evento);
    }

    private function registroCambios(): RegistroJsonl
    {
        return new RegistroJsonl(dirname($this->rutaEstado) . '/cambios.jsonl');
    }
}
