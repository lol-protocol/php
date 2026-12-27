<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Cuenta;

use App\Repositories\Genealogy\RevisionRepository;

/**
 * The texts that wait for the owner to read them.
 *
 * Part of App\Controllers\Genealogy\CuentaController (its constants and state): it only holds the methods.
 */
trait Revision
{
    /**
     * /0/5/ — the titles and descriptions a visitor does not see until the owner reads them. The form posts to this URL a
     * decision per text (`decision[tipo:id]`) with the fingerprint of what was on the page (`huella[tipo:id]`), so that a
     * text changed meanwhile is not published unread. `resto` publishes the ones on the page with no decision, and
     * `reabrir` takes one back.
     *
     * @param array<string, mixed> $params
     */
    public function revision(array $params = []): string
    {
        $repo = new RevisionRepository($this->db());
        $respuesta = $this->exigirFormularioDelPropietario() ?? $this->paginaSinEnviar(static fn(): string => view('genealogy/cuenta/revision', [
            'pendientes' => $repo->pendientes(), 'esperan' => $repo->cuantasEsperan(), 'decididas' => $repo->decididas(),
        ]));
        if ($respuesta !== null) {
            return $respuesta;
        }

        $reabrir = $this->textoPost('reabrir');
        if ($reabrir !== '') {
            $cual = self::textoDe($reabrir);
            if ($cual === null || !$repo->reabrir(...$cual)) {
                return $this->peticionIncorrecta('Texto inválido');
            }
            log_info('texto devuelto a la revision', ['tipo' => $cual[0], 'id' => $cual[1]]);

            return $this->redirigirConAviso('Vuelve a esperar tu revisión, y un visitante ya no lo ve.', cuenta(5));
        }

        return $this->guardarDecisiones($repo);
    }

    private function guardarDecisiones(RevisionRepository $repo): string
    {
        $decisiones = is_array($_POST['decision'] ?? null) ? $_POST['decision'] : [];
        $resto = $this->textoPost('resto') === 'publicar' ? 'publicar' : '';
        $hechas = ['publicar' => 0, 'reservar' => 0];
        $cambiaron = 0;
        foreach (is_array($_POST['huella'] ?? null) ? $_POST['huella'] : [] as $clave => $huella) {
            $cual = self::textoDe((string)$clave);
            $decision = $decisiones[$clave] ?? $resto;
            if ($cual === null || !is_string($huella) || !is_string($decision) || ($decision !== '' && !isset($hechas[$decision]))) {
                return $this->peticionIncorrecta('Texto o decisión inválidos');
            }
            if ($decision !== '') {
                $repo->decidir($cual[0], $cual[1], $huella, $decision) ? $hechas[$decision]++ : $cambiaron++;
            }
        }
        // How many, never which text nor what it says.
        log_info('textos revisados', $hechas + ['cambiaron' => $cambiaron]);

        return $this->redirigirConAviso("Publicados: {$hechas['publicar']}. Sin publicar: {$hechas['reservar']}."
            . ($cambiaron > 0 ? " Cambiaron mientras los leías y siguen esperando: {$cambiaron}." : ''), cuenta(5));
    }

    /** @return array{string, int}|null the type and the id of «tipo:id»; null when it is not one */
    private static function textoDe(string $clave): ?array
    {
        return preg_match('/^([a-z]+):(\d{1,18})\z/', $clave, $m) === 1 && isset(RevisionRepository::TIPOS[$m[1]]) ? [$m[1], (int)$m[2]] : null;
    }
}
