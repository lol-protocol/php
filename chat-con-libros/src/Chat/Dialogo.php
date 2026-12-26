<?php
declare(strict_types=1);

namespace ChatLibros\Chat;

use ChatLibros\Ia\Generador;
use ChatLibros\Ia\GeneradorError;
use ChatLibros\Libros\Libro;

/**
 * Una conversación: decide, para cada pregunta, si responde por reglas, buscando en el libro o
 * (si hay un Generador) redactando con un modelo de lenguaje a partir de los pasajes encontrados.
 *
 * Con IA, el modelo solo se llama cuando la búsqueda encontró pasajes: si el libro no habla de
 * eso, se dice «no encuentro» sin gastar una llamada y sin darle pie a inventar. Si la llamada
 * falla, se muestra la búsqueda normal con un aviso.
 *
 * @phpstan-import-type Pasaje from Libro
 * @phpstan-type Turno array{pregunta:string, respuesta:string}
 * @phpstan-type Respuesta array{texto:string, modo:string, citas:list<Pasaje>, aviso?:string}
 */
final class Dialogo
{
    /** Pasajes que se le dan al modelo como mucho. */
    public const MAX_PASAJES_IA = 4;

    /** Turnos anteriores que se le dan al modelo como mucho. */
    public const MAX_HISTORIAL = 3;

    public function __construct(
        private readonly Conversador $conversador,
        private readonly ?Generador $generador = null,
    ) {
    }

    /**
     * @param list<Turno> $historial turnos anteriores, del más viejo al más nuevo
     * @return Respuesta
     *         modo: «reglas» (saludo, autor, resumen…), «busqueda» (pasajes citados) o «ia»
     */
    public function responder(string $pregunta, array $historial = []): array
    {
        $regla = $this->conversador->intencion($pregunta);
        if ($regla !== null) {
            return self::respuesta($regla, 'reglas');
        }
        if ($this->generador === null) {
            return self::respuesta($this->conversador->citar($pregunta, $this->anterior($historial)), 'busqueda');
        }

        $historial = array_slice($historial, -self::MAX_HISTORIAL);
        $consulta = $this->consulta($pregunta, $historial);
        $pasajes = $this->conversador->pasajesPara($consulta, self::MAX_PASAJES_IA);
        if ($pasajes === []) {
            return self::respuesta($this->conversador->noEncuentro($pregunta), 'busqueda');
        }

        $citas = array_map(
            static fn (array $p): array => ['capitulo' => $p['capitulo'], 'texto' => Conversador::extracto($p['texto'], 500)],
            $pasajes,
        );
        try {
            $libro = $this->conversador->libro();
            $texto = $this->generador->generar($libro->titulo, $libro->autor, $pregunta, $citas, $historial);
        } catch (GeneradorError $e) {
            // Con los pasajes que ya se encontraron: una pregunta corta, sola, no encontraría nada.
            return self::respuesta(
                $this->conversador->presentar(array_slice($pasajes, 0, Conversador::MAX_CITAS), $this->conversador->terminosParaBuscar($consulta), $pregunta),
                'busqueda',
                [],
                $this->conversador->avisoDeFalloIa($pregunta, $e->getMessage()),
            );
        }
        return self::respuesta($texto, 'ia', $citas);
    }

    /**
     * @param list<Pasaje> $citas
     * @return Respuesta
     */
    private static function respuesta(string $texto, string $modo, array $citas = [], ?string $aviso = null): array
    {
        $respuesta = ['texto' => $texto, 'modo' => $modo, 'citas' => $citas];
        return $aviso === null ? $respuesta : $respuesta + ['aviso' => $aviso];
    }

    /**
     * Qué buscar en el libro para el modelo, que ve los dos turnos: una pregunta corta («¿y la hermana?») se completa con la anterior,
     * porque sola no alcanza para encontrar nada.
     *
     * @param list<Turno> $historial
     */
    private function consulta(string $pregunta, array $historial): string
    {
        $anterior = $this->anterior($historial);
        return $anterior !== '' && (new Seguimiento($this->conversador))->esCorta($pregunta) ? Seguimiento::juntas($anterior, $pregunta) : $pregunta;
    }

    /** @param list<Turno> $historial; da la última pregunta con tema (no lo tienen «hola», «¿quién lo escribió?» ni «¿por qué?»), o vacío */
    private function anterior(array $historial): string
    {
        foreach (array_reverse($historial) as $turno) {
            if ($this->conversador->tieneTema($turno['pregunta'])) {
                return $turno['pregunta'];
            }
        }
        return '';
    }
}
