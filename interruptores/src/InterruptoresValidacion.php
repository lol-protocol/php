<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Lo que impide un cambio: dependencias sin cubrir y mínimos de opciones, de un cambio o de un estado completo. */
trait InterruptoresValidacion
{
    /**
     * Lo que está roto en el estado actual (el leído o el de la instantánea): una función encendida sin una dependencia
     * encendida, o sin su mínimo de opciones, y lo mismo para sus opciones encendidas.
     *
     * @return list<string>
     */
    private function erroresDelEstado(): array
    {
        $errores = [];
        foreach ($this->funciones as $id => $f) {
            if (!$this->propio($id)) {
                continue;
            }
            array_push($errores, ...$this->dependenciasSinCubrir($id, $f['depende_de']));
            if ($f['min_opciones'] > 0 && $this->minimoSinCubrir($id, null)) {
                $errores[] = "«{$id}» necesita al menos {$f['min_opciones']} opción(es) encendida(s).";
            }
            foreach ($f['opciones'] as $o) {
                if ($this->propio("{$id}:{$o['id']}")) {
                    array_push($errores, ...$this->dependenciasSinCubrir("{$id}:{$o['id']}", $o['depende_de']));
                }
            }
        }
        return $errores;
    }

    /**
     * @param list<string> $deps
     * @return list<string>
     */
    private function dependenciasSinCubrir(string $ref, array $deps): array
    {
        $errores = [];
        foreach ($deps as $dep) {
            if (!$this->activo($dep)) {
                $errores[] = "«{$ref}» necesita encendida: {$dep}.";
            }
        }
        return $errores;
    }

    /** Por qué cambiar() rechazaría este cambio, o null si se puede: dependencias y mínimos, las mismas reglas. */
    public function motivoParaNoCambiar(string $ref, bool $encendido): ?string
    {
        try {
            $this->validarCambio($ref, $encendido);
        } catch (DependenciaRota $e) {
            return $e->getMessage();
        }
        return null;
    }

    /** @throws DependenciaRota si el cambio dejaría algo roto (con el estado bloqueado). */
    private function validarCambio(string $ref, bool $encendido): void
    {
        [$id, $opcion] = $this->partir($ref);
        $min = $this->funciones[$id]['min_opciones'];

        if ($encendido) {
            $faltan = $this->faltanParaEncender($ref);
            if ($faltan !== []) {
                throw new DependenciaRota("«{$ref}» necesita encendidas: " . implode(', ', $faltan) . '.');
            }
            if ($opcion === null && $this->minimoSinCubrir($id, null)) {
                throw new DependenciaRota("«{$id}» necesita al menos {$min} opción(es) encendida(s).");
            }
            return;
        }
        $dependientes = $this->dependientesActivos($ref);
        if ($dependientes !== []) {
            throw new DependenciaRota("«{$ref}» no se puede apagar mientras estén encendidas: " . implode(', ', $dependientes) . '.');
        }
        // El mínimo solo rige mientras la función está encendida.
        if ($opcion !== null && $this->propio($id) && $this->minimoSinCubrir($id, $opcion)) {
            throw new DependenciaRota("«{$id}» necesita al menos {$min} opción(es) encendida(s): no se puede apagar «{$opcion}».");
        }
    }

    /**
     * ¿Tendría $id menos opciones encendidas que su mínimo?
     * Si $opcionQueSeApaga no es null, se cuenta como si ya estuviera apagada.
     */
    private function minimoSinCubrir(string $id, ?string $opcionQueSeApaga): bool
    {
        $min = (int) $this->funciones[$id]['min_opciones'];
        if ($min === 0) {
            return false;
        }
        $on = 0;
        foreach ($this->funciones[$id]['opciones'] as $o) {
            $on += $o['id'] !== $opcionQueSeApaga && $this->propio("{$id}:{$o['id']}") ? 1 : 0;
        }
        return $on < $min;
    }
}
