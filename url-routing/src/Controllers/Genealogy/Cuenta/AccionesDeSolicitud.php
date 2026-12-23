<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Cuenta;

use App\Repositories\Genealogy\EntregaRepository;
use App\Repositories\Genealogy\RectificacionRepository;
use App\Repositories\Genealogy\SolicitudRepository;
use App\Support\Web\SitioUrl;

/**
 * What the owner does about the persona of a pending solicitud (a delivery with a key, or a simulated correction).
 *
 * Part of App\Controllers\Genealogy\Cuenta\Solicitudes (and so of CuentaController): it only holds the method.
 */
trait AccionesDeSolicitud
{
    /**
     * The two things the owner can do from the panel about the persona of a pending solicitud, after checking who asks.
     * The persona is the one the solicitud names, never one typed in the form. The result is the response itself and is
     * never stored (a delivery's link and key cannot be recovered), and the page is private and no-store like every page
     * of the owner. Applying a correction stays in bin/persona.php: here it is only shown.
     */
    private function accionSobreLaPersona(SolicitudRepository $repo, string $accion): string
    {
        $numero = $this->postString('solicitud');
        $solicitud = ctype_digit($numero) ? $repo->ver((int)$numero) : null;
        if ($solicitud === null || $solicitud['estado'] !== 'pendiente') {
            return $this->handleNotFound('No hay una solicitud pendiente con ese número');
        }
        $persona = (int)$solicitud['persona_id'];
        $datos = ['solicitud' => (int)$numero, 'persona' => $persona, 'accion' => $accion, 'error' => null];

        try {
            if ($accion === 'entrega') {
                $dias = $this->postString('dias', (string)EntregaRepository::VIGENCIA_DIAS);
                if (!ctype_digit($dias)) {
                    throw new \DomainException('La vigencia es un número de días, de 1 a 90.');
                }
                $entrega = (new EntregaRepository($this->db()))->crear($persona, (int)$dias);
                $base = SitioUrl::de('SITE_URL_GENEALOGY');
                // The number and the persona only: never the link nor the key.
                log_info('entrega con clave creada desde el panel', ['solicitud' => (int)$numero, 'entrega' => $entrega['id'], 'persona' => $persona]);
                $datos['entrega'] = $entrega + ['enlace' => "{$base}/e/{$entrega['token']}/"];
            } else {
                $suceso = $this->postString('suceso');
                if ($suceso !== '' && !ctype_digit($suceso)) {
                    throw new \DomainException('El suceso es un número.');
                }
                $campo = $this->postString('campo');
                $datos['campo'] = $campo;
                $datos['simulacion'] = (new RectificacionRepository($this->db()))->rectificar($persona, $campo, $this->postString('valor'), $suceso === '' ? null : (int)$suceso, null, false);
                $datos['frase'] = RectificacionRepository::loQueVeUnVisitante($datos['simulacion']);
            }
        } catch (\DomainException $e) {
            $datos['error'] = $e->getMessage();
            http_response_code(422);
        }

        return view('genealogy/cuenta/solicitud-resultado', $datos);
    }
}
