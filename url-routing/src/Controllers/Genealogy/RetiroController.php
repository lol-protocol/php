<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Controllers\Concerns\ConFormularioPublico;
use App\Controllers\Genealogy\Retiro\ErroresDelFormulario;
use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Dominio\FiltroPedidos;
use App\Support\Nucleo\Textos;

/**
 * /r/{id}/ — anyone, with an account or without one, can ask for a page to be withdrawn: the
 * person it talks about, a relative of a deceased one, or whoever thinks it breaks the terms of use
 * (see TERMINOS-DE-USO.md at the root of the repository). The form posts to this same URL. The
 * pedido waits for the owner in /0/3/: receiving it hides nothing by itself, or anyone could take
 * any page down.
 */
class RetiroController extends BaseController
{
    use ConFormularioPublico;
    use ErroresDelFormulario;

    /** A pedido a visitor may send per hour (RETIRO_MAX_POR_HORA). One hour is \App\Support\Seguridad\RateLimiter::VENTANA_MAXIMA, the longest window it remembers. */
    private const MAX_POR_HORA = 3;
    /** Pedidos waiting on one page before it stops taking more (RETIRO_MAX_PENDIENTES). */
    private const MAX_PENDIENTES = 10;

    /**
     * @param array<string, mixed> $params
     */
    public function pedir(array $params = []): string
    {
        $denegado = $this->exigirMetodoDeFormulario();
        if ($denegado !== null) {
            return $denegado;
        }

        $id = self::primerSegmento($params);
        $tipo = self::tipoDeId($id);
        $repo = new RetiroRepository($this->db());
        if ($tipo === null || !$repo->existe($tipo, (int)$id)) {
            return $this->handleNotFound();
        }

        $valores = ['motivo' => $this->postString('motivo')] + $this->detalleYContacto();

        return $this->responderFormulario(
            'genealogy/retiro/pedir',
            ['tipo' => $tipo, 'id' => $id, 'motivos' => RetiroRepository::MOTIVOS],
            $valores,
            self::errores(...),
            descartar: function () use ($tipo, $id): string {
                log_info('pedido de retiro descartado: campo trampa', ['tipo' => $tipo, 'id' => (int)$id]);
                return $this->redirectConAviso(Textos::t('retiro.flash.trampa'), enlace($tipo, $id));
            },
            recibir: fn(): string => $this->recibir($repo, $tipo, $id, $valores),
        );
    }

    /** @param array{motivo: string, detalle: string, contacto: string} $valores */
    private function recibir(RetiroRepository $repo, string $tipo, string $id, array $valores): string
    {
        $titulo429 = Textos::t('error.429_pedidos');
        $negado = $this->sinCupoPorHora('retiro', 'RETIRO_MAX_POR_HORA', self::MAX_POR_HORA, Textos::t('retiro.limite.hora'), $titulo429)
            ?? $this->colaLlena($repo->pendientesDe($tipo, (int)$id), 'RETIRO_MAX_PENDIENTES', self::MAX_PENDIENTES, Textos::t('retiro.limite.pagina'), $titulo429);
        if ($negado !== null) {
            return $negado;
        }

        $numero = $repo->crear($tipo, (int)$id, $valores['motivo'], $valores['detalle'], $valores['contacto'], FiltroPedidos::marcas($valores['detalle']));
        // The number and the page only: never who asked nor what they wrote.
        log_info('pedido de retiro recibido', ['pedido' => $numero, 'tipo' => $tipo, 'id' => (int)$id]);
        return $this->redirectConAviso(Textos::t('retiro.flash.ok', ['numero' => $numero, 'correo' => $valores['contacto']]), enlace($tipo, $id));
    }
}
