<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

require_once __DIR__ . '/Archivos.php';
require_once __DIR__ . '/Tiempo.php';
require_once __DIR__ . '/Excepciones.php';
require_once __DIR__ . '/RegistroJsonl.php';
require_once __DIR__ . '/CargadorCatalogo.php';
require_once __DIR__ . '/NormalizadorFuncion.php';
require_once __DIR__ . '/InterruptoresCatalogo.php';
require_once __DIR__ . '/InterruptoresRefs.php';
require_once __DIR__ . '/InterruptoresCambios.php';
require_once __DIR__ . '/InterruptoresValidacion.php';
require_once __DIR__ . '/InterruptoresEstado.php';
require_once __DIR__ . '/InterruptoresDependencias.php';
require_once __DIR__ . '/InterruptoresRegistro.php';

/**
 * Interruptores de funciones y de sus opciones.
 *
 * Una «referencia» (ref) es el id de una función, p. ej. `gen.vistas`,
 * o el de una opción de ella, p. ej. `gen.vistas:abanico`.
 *
 * - El catálogo (catalogo.json) dice qué existe y de qué depende cada cosa.
 * - El estado (var/estado.json) guarda solo los interruptores que no están en su
 *   valor por defecto. Las claves son refs.
 *
 * Estado efectivo (lo que el sitio debe usar):
 *  - una función está encendida si su interruptor lo está;
 *  - una opción está encendida si su función lo está Y su propio interruptor lo está.
 *
 * Reglas (las mismas que aplica el panel):
 *  - no se enciende una función si alguna de sus dependencias no está encendida
 *    (las dependencias pueden ser funciones u opciones);
 *  - no se apaga algo si una función encendida lo necesita;
 *  - una función con `min_opciones` no puede quedarse sin ese mínimo de opciones encendidas.
 *
 * Está repartida por temas: el catálogo, el estado guardado, las dependencias y el registro viven en los `Interruptores*.php`
 * de al lado (traits); aquí quedan el constructor y los módulos que se juntan.
 */
final class Interruptores
{
    use InterruptoresCatalogo;
    use InterruptoresRefs;
    use InterruptoresCambios;
    use InterruptoresValidacion;
    use InterruptoresEstado;
    use InterruptoresDependencias;
    use InterruptoresRegistro;

    /** Qué hace el sitio con una función apagada. */
    public const POLITICAS_AL_APAGAR = NormalizadorFuncion::POLITICAS_AL_APAGAR;

    public function __construct(
        private readonly string $rutaCatalogo,
        private readonly string $rutaEstado,
    ) {
        $this->cargarCatalogo($this->rutaCatalogo);
    }
}
