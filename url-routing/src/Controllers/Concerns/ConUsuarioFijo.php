<?php

declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\Repositories\UsuarioRepository;

/** The fixed user of the account area (DEFAULT_USER_ID): to read it, to show it, and what to say when it is missing. */
trait ConUsuarioFijo
{
    /**
     * The 404 text for the account area when the fixed user does not exist. Only the owner reaches
     * it (she has already proved who she is), so it can say what is missing: on a new database
     * /0/ would otherwise answer 404 to the right credentials and look like a wrong token.
     */
    protected function sinUsuario(): string
    {
        return 'No existe el usuario ' . self::DEFAULT_USER_ID . ' de esta base de datos (ver docs/DESPLIEGUE.md, paso 4)';
    }

    /**
     * The fixed user of the account area (DEFAULT_USER_ID).
     *
     * @return array<string, mixed>|null
     */
    protected function usuario(): ?array
    {
        return (new UsuarioRepository($this->db()))->find(self::DEFAULT_USER_ID);
    }

    /** A page that shows the account's user, or a 404 when that user doesn't exist. */
    protected function conUsuario(string $view): string
    {
        $usuario = $this->usuario();
        if ($usuario === null) {
            return $this->handleNotFound($this->sinUsuario());
        }

        return view($view, ['usuario' => $usuario]);
    }
}
