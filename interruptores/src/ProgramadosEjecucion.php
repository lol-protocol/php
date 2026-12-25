<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Aplicar lo vencido: lo que corre el cron con `bin/programados.php ejecutar`. */
trait ProgramadosEjecucion
{
    /**
     * Aplica lo vencido, en orden. Un error de uno no frena a los demás.
     *
     * @return list<array{id: string, estado: string, resultado: string}>
     */
    public function ejecutarVencidos(Interruptores $interruptores, Escenas $escenas): array
    {
        $hechos = [];
        $this->modificar(function (array $lista) use ($interruptores, $escenas, &$hechos): array {
            $ahora = $this->ahora();
            usort($lista, static fn (array $a, array $b): int => $a['cuando'] <=> $b['cuando']);
            foreach ($lista as &$p) {
                if ($p['estado'] !== 'pendiente' || $p['cuando'] > $ahora) {
                    continue;
                }
                $quien = 'programado:' . $p['creado_por'];
                try {
                    if (isset($p['accion']['escena'])) {
                        $cambiados = $escenas->aplicar($p['accion']['escena'], $quien);
                    } else {
                        $cambiados = $interruptores->aplicar([$p['accion']['ref'] => $p['accion']['valor']], $quien, 'programado:' . $p['id']);
                    }
                    $p['estado'] = 'hecho';
                    $p['resultado'] = count($cambiados) . ' interruptor(es) cambiado(s)';
                } catch (\Throwable $e) {
                    $p['estado'] = 'error';
                    $p['resultado'] = Archivos::limpiarTexto($e->getMessage(), 300);
                }
                $p['ejecutado'] = $ahora;
                $hechos[] = ['id' => $p['id'], 'estado' => $p['estado'], 'resultado' => $p['resultado']];
            }
            unset($p);
            return AccionProgramada::podar($lista);
        });
        return $hechos;
    }
}
