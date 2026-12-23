<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use RuntimeException;
use SistemaNuevo\Api\Peticion;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Auth\Sesion;
use SistemaNuevo\Datos\AlmacenNotas;
use SistemaNuevo\Datos\AlmacenRegistroNotas;
use SistemaNuevo\Notas\FiltroNotas;

/**
 * Endpoint: /api/notes. Notas libres del admin sobre una acción puntual. Cada nota pasa por
 * el filtro (FiltroNotas) antes de guardarse, y cada guardado queda en registro_notas.
 */
final class NotasEndpoint
{
    /** Largo máximo de una nota, en caracteres. La interfaz pone el mismo tope en el textarea (nota-bloque.js). */
    public const MAX_CARACTERES = 5000;

    public static function demasiadoLarga(string $texto): bool
    {
        return mb_strlen(trim($texto)) > self::MAX_CARACTERES;
    }

    public static function atender(): void
    {
        if (!Peticion::exigirMutacion('POST')) {
            return;
        }

        $body = Peticion::cuerpoJson();
        self::guardar(
            is_string($body['accion_id'] ?? null) ? $body['accion_id'] : '',
            is_string($body['texto'] ?? null) ? $body['texto'] : '',
            Sesion::usuarioActual() ?? ''
        );
    }

    /**
     * Valida el pedido, pasa la nota por el filtro y la guarda (o la borra, si viene en blanco), y responde.
     * Es lo que atender() hace una vez leído el cuerpo: separado para probarlo sin sesión ni CSRF.
     */
    public static function guardar(string $accionId, string $texto, string $administrador): void
    {
        if ($accionId === '') {
            Respuestas::error(400, 'accion_id_requerido', 'accion_id es requerido');
            return;
        }
        if (self::demasiadoLarga($texto)) {
            Respuestas::error(400, 'nota_demasiado_larga', 'la nota supera ' . self::MAX_CARACTERES . ' caracteres');
            return;
        }

        $almacen = AlmacenNotas::abrir();

        // Chequeo explícito en vez de esperar la violación de FK del INSERT: guardar()
        // con texto vacío deriva a un DELETE, que no falla aunque accion_id no exista
        // -- sin este chequeo, la respuesta sería 200 en vez de 404 solo en ese caso.
        if (!$almacen->accionExiste($accionId)) {
            Respuestas::error(404, 'accion_no_encontrada', 'acción no encontrada');
            return;
        }

        $registro = AlmacenRegistroNotas::abrir();
        if (trim($texto) === '') {
            $almacen->guardar($accionId, $texto);
            $registro->anotar($accionId, $administrador, 'borrada', [], '');
            Respuestas::responder(['ok' => true, 'texto' => '']);
            return;
        }

        try {
            ['decision' => $decision, 'motivos' => $motivos] = FiltroNotas::desdeEntorno()->revisar($texto);
        } catch (RuntimeException $e) {
            error_log('notas: ' . $e->getMessage());
            Respuestas::error(503, 'filtro_no_disponible', 'el filtro de notas no está disponible: la nota no se guardó');
            return;
        }
        $registro->anotar($accionId, $administrador, AlmacenRegistroNotas::DECISIONES[$decision], $motivos, $texto);
        if ($decision === 'reject') {
            Respuestas::error(422, 'nota_rechazada', 'la nota tiene insultos o amenazas: no se guardó', ['motivos' => $motivos]);
            return;
        }

        $almacen->guardar($accionId, $texto);
        Respuestas::responder(['ok' => true, 'texto' => trim($texto), 'revisar' => $decision === 'review', 'motivos' => $motivos]);
    }
}
