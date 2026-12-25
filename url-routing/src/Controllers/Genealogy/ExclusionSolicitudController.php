<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Controllers\Concerns\ConFormularioPublico;
use App\Controllers\Genealogy\ExclusionSolicitud\Confirmacion;
use App\Controllers\Genealogy\ExclusionSolicitud\Cupo;
use App\Controllers\Genealogy\ExclusionSolicitud\ErroresDelFormulario;
use App\Repositories\Genealogy\ExclusionRepository;
use App\Repositories\Genealogy\PersonaRepository;

/**
 * /q/{id}/ — anyone can ask for a persona not to be shown: the person, a direct relative if they died, or a proxy.
 * It only starts a request: it hides nothing until the reviewer verifies it in /x/.
 *
 * It answers the same whoever the id is. The form is a 200 for any persona-shaped id; sending it gives the same
 * confirmation whether the persona exists, whether a request on her is already open, or whether the request was a
 * bot's. Otherwise this page would say which persona exist and which are excluded, which is what an exclusion
 * protects. The only answers that differ are the ones that do not depend on the persona: a bad form (422), a wrong
 * CSRF token (403), or too many requests (429).
 *
 * It asks for two closed lists (who is asking, and why), whether to hide her while it is decided (which hides nothing
 * until the reviewer applies it) and an e-mail to answer to, which is kept apart from the request
 * and erased 12 months after the decision (ExclusionRepository::depurarContactos()). No name, no free text and no proof:
 * the proof is what the reviewer saw, never a document sent through here (question 34 of PREGUNTAS-PARA-ABOGADO.md).
 */
class ExclusionSolicitudController extends BaseController
{
    use ConFormularioPublico;
    use Confirmacion;
    use Cupo;
    use ErroresDelFormulario;

    /** A request a visitor may send per hour (EXCLUSION_MAX_POR_HORA). One hour is RateLimiter::VENTANA_MAXIMA. */
    private const MAX_POR_HORA = 3;
    /** Requests waiting for a decision before the form stops taking more (EXCLUSION_MAX_PENDIENTES). */
    private const MAX_PENDIENTES = 200;
    /** Who is on the event: this one is nobody the site knows. */
    private const ACTOR = 'formulario';

    /**
     * @param array<string, mixed> $params
     */
    public function pedir(array $params = []): string
    {
        $denegado = $this->exigirMetodoDeFormulario();
        if ($denegado !== null) {
            return $denegado;
        }

        // The shape of the id, never whether it exists.
        $id = self::primerSegmento($params);
        if (self::tipoDeId($id) !== 'persona' || $id[0] === '0') {
            return $this->handleNotFound();
        }

        $valores = ['solicitante' => $this->postString('solicitante'), 'motivo' => $this->postString('motivo'), 'contacto' => trim($this->postString('contacto')), 'bloqueo' => $this->postString('bloqueo')];

        return $this->responderFormulario(
            'genealogy/exclusion/pedir',
            ['id' => $id],
            $valores,
            self::errores(...),
            descartar: fn(): string => $this->confirmar($id),
            recibir: fn(): string => $this->recibir($id, $valores),
        );
    }

    /** @param array{solicitante: string, motivo: string, contacto: string, bloqueo: string} $valores */
    private function recibir(string $id, array $valores): string
    {
        $repo = new ExclusionRepository($this->db());
        $negado = $this->sinCupo($repo, self::MAX_POR_HORA, self::MAX_PENDIENTES);
        if ($negado !== null) {
            return $negado;
        }

        // An id that was merged away (a form left open, an old bookmark) is still her: without this the request would be dropped.
        $persona = (new PersonaRepository($this->db(), $this->privacidad()))->aliasDe((int)$id) ?? (int)$id;
        // Whether she already has a request open is decided by the unique index, not by a read first: two sends at once
        // cannot both get in. Either way the answer is the same.
        if ($repo->personaExiste($persona) && $repo->solicitarSiLibre(bin2hex(random_bytes(16)), $persona, $valores['solicitante'], $valores['motivo'], self::ACTOR, contacto: $valores['contacto'], pideBloqueo: $valores['bloqueo'] === '1')) {
            // That a request arrived, and nothing of it: not the persona, who asked nor why.
            log_info('exclusión solicitada');
        }

        return $this->confirmar($id);
    }
}
