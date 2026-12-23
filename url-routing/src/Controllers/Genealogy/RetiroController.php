<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Controllers\Concerns\ConFormularioPublico;
use App\Controllers\Genealogy\Retiro\ErroresDelFormulario;
use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Dominio\FiltroPedidos;
use App\Support\Nucleo\Config;
use App\Support\Nucleo\ServiceLocator;
use App\Support\Nucleo\Textos;
use App\Support\Nucleo\Tiempo;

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
        $denegado = $this->exigirMetodo('GET', 'HEAD', 'POST');
        if ($denegado !== null) {
            return $denegado;
        }

        $id = (string)($params['ruta'][0] ?? '');
        $tipo = ServiceLocator::getInstance()->getRouter()->typeForId($id);
        $repo = new RetiroRepository($this->db());
        if ($tipo === null || !$repo->existe($tipo, (int)$id)) {
            return $this->handleNotFound();
        }

        $valores = [
            'motivo' => $this->postString('motivo'),
            'detalle' => trim($this->postString('detalle')),
            'contacto' => trim($this->postString('contacto')),
        ];

        return $this->responderFormulario(
            'genealogy/retiro/pedir',
            ['tipo' => $tipo, 'id' => $id, 'motivos' => RetiroRepository::MOTIVOS],
            $valores,
            self::errores(...),
            descartar: function () use ($tipo, $id): string {
                log_info('pedido de retiro descartado: campo trampa', ['tipo' => $tipo, 'id' => (int)$id]);
                $this->flash(Textos::t('retiro.flash.trampa'));

                return $this->redirect(enlace($tipo, $id));
            },
            recibir: fn(): string => $this->recibir($repo, $tipo, $id, $valores),
        );
    }

    /** @param array{motivo: string, detalle: string, contacto: string} $valores */
    private function recibir(RetiroRepository $repo, string $tipo, string $id, array $valores): string
    {
        $titulo429 = Textos::t('error.429_pedidos');
        $sinCupo = $this->sinCupoPorHora('retiro', 'RETIRO_MAX_POR_HORA', self::MAX_POR_HORA, Textos::t('retiro.limite.hora'), $titulo429);
        if ($sinCupo !== null) {
            return $sinCupo;
        }
        if ($repo->pendientesDe($tipo, (int)$id) >= Config::getInt('RETIRO_MAX_PENDIENTES', self::MAX_PENDIENTES)) {
            return $this->demasiados(Textos::t('retiro.limite.pagina'), Tiempo::HORA, $titulo429);
        }

        $numero = $repo->crear($tipo, (int)$id, $valores['motivo'], $valores['detalle'], $valores['contacto'], FiltroPedidos::marcas($valores['detalle']));
        // The number and the page only: never who asked nor what they wrote.
        log_info('pedido de retiro recibido', ['pedido' => $numero, 'tipo' => $tipo, 'id' => (int)$id]);
        $this->flash(Textos::t('retiro.flash.ok', ['numero' => $numero, 'correo' => $valores['contacto']]));

        return $this->redirect(enlace($tipo, $id));
    }
}
