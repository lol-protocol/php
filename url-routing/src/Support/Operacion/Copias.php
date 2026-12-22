<?php

declare(strict_types=1);

namespace App\Support\Operacion;

use App\Support\Nucleo\Tiempo;
use App\Support\Operacion\Copias\Archivos;
use App\Support\Operacion\Copias\Cifrado;
use App\Support\Operacion\Copias\Envio;
use App\Support\Operacion\Copias\Respaldo;
use App\Support\Operacion\Copias\Verificacion;
use App\Support\Operacion\Copias\Vigilancia;

/**
 * Copies of a site's database for bin/copias.php (docs/DESPLIEGUE.md, section 11): one file per site and per day,
 * named «{site}-YYYY-MM-DD.dump» (PostgreSQL) or «{site}-YYYY-MM-DD.sqlite» (SQLite), and the old ones deleted by the
 * date in their name. It only delegates: the work is in Support/Operacion/Copias/, one class per job.
 *
 * - Respaldo makes a copy: written to a «.parcial» file, checked, and only then renamed, so a copy that failed half way
 *   is never taken for a good one; readable by its owner alone (it holds what the site hides from visitors).
 * - Cifrado encrypts it with age when there are recipients (the copy ends in «.age» and the server holds nothing it could
 *   decrypt); it never falls back to a plain copy when encrypting fails.
 * - Verificacion really restores a copy and counts the rows of every table, which a copy that «passed» when it was made
 *   does not prove; Vigilancia says when the newest copy is too old or missing, which a cron that stopped never says.
 * - Envio takes a copy off the server with the command the owner gives it, one file at a time.
 */
final class Copias
{
    /**
     * @param list<string> $destinatarios age public keys to encrypt for; empty: the copies are not encrypted
     */
    public function __construct(private readonly string $destino, private readonly int $dias = 30, private readonly array $destinatarios = [])
    {
        if ($dias < 1 || $dias > 3650) {
            throw new \InvalidArgumentException('Los días de conservación son un número de 1 a 3650.');
        }
        Cifrado::validar($destinatarios);
    }

    /**
     * Makes today's copy of one site's database and returns its path.
     *
     * @throws \RuntimeException when the copy could not be made or does not check out (nothing is left behind)
     */
    public function respaldar(string $sitio, string $dsn, string $usuario = '', string $clave = ''): string
    {
        return Respaldo::hacer($this->destino, $this->destinatarios, $sitio, $dsn, $usuario, $clave);
    }

    /**
     * Deletes the copies of $sitio dated more than $dias days ago (by the date in the name, so what the file
     * system says about modification times does not matter). Today's copy and any file that is not a copy are left
     * alone. Call it only after respaldar() succeeded, or a failing backup would still age out the good ones.
     *
     * @return list<string> the names that were deleted
     */
    public function rotar(string $sitio): array
    {
        $limite = Tiempo::dia(Tiempo::haceDias($this->dias));
        $borrados = [];
        foreach (Archivos::copias($this->destino) as $copia) {
            if ($copia['sitio'] === $sitio && $copia['fecha'] < $limite && @unlink($this->destino . '/' . $copia['nombre'])) {
                $borrados[] = $copia['nombre'];
            }
        }

        return $borrados;
    }

    /**
     * Says what is wrong with the copies of $sitios: none at all, the newest too old, or empty. See Vigilancia.
     *
     * @param list<string> $sitios
     * @return list<string> one sentence per problem; empty when every site has a recent copy
     */
    public function vigilar(array $sitios, int $maxDias, ?\DateTimeImmutable $hoy = null): array
    {
        return Vigilancia::problemas($this->destino, $sitios, $maxDias, $hoy);
    }

    /**
     * Restores a copy for real and counts the rows of every table: a SQLite copy is opened (integrity_check) and a
     * PostgreSQL dump is restored into a scratch database that is dropped afterwards (createdb, pg_restore, psql and
     * dropdb on the PATH, and a role that may create databases; the connection comes from $entornoPg, the PG* variables).
     * An encrypted copy needs $identidad, the file with the age private key, which is never kept on the server: so this is
     * meant to be run where the key is. The decrypted copy lives in a temporary file that is deleted.
     *
     * @param array<string, string> $entornoPg PGHOST, PGPORT, PGUSER, PGPASSWORD... for the scratch database
     * @return array<string, int> rows per table
     * @throws \RuntimeException when the copy cannot be restored or has no tables at all
     */
    public function verificar(string $archivo, ?string $identidad = null, array $entornoPg = []): array
    {
        return Verificacion::contar($archivo, $identidad, $entornoPg);
    }

    /**
     * Runs the owner's command to take a copy off the server. See Envio.
     *
     * @throws \RuntimeException when the command fails
     */
    public function enviar(string $comando, string $archivo): void
    {
        Envio::enviar($comando, $archivo);
    }
}
