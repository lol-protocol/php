<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

/**
 * Una carpeta de copias en la que se puede confiar: es de esta persona, no es un enlace y nadie más la puede
 * escribir (otra cuenta podría dejar ahí una copia falsa). Se escribe aparte y se renombra, y se borran las más viejas.
 */
final class CarpetaDeCopias
{
    public function __construct(private readonly string $carpeta, private readonly int $maxCopias)
    {
    }

    /** La carpeta de copias de un proyecto dentro de la temporal del sistema: una por raíz, para que dos instalaciones no se mezclen. */
    public static function temporal(string $nombre, string $raiz): string
    {
        return sys_get_temp_dir() . "/$nombre-" . hash('crc32b', $raiz);
    }

    /** El contenido de la copia; null si no hay o si la carpeta no es segura. */
    public function leer(string $clave): ?string
    {
        $ruta = $this->ruta($clave);
        if (!$this->segura() || !is_file($ruta)) {
            return null;
        }
        $contenido = @file_get_contents($ruta);
        return $contenido === false ? null : $contenido;
    }

    /** @param string|list<string> $contenido si viene en partes, se escriben seguidas */
    public function guardar(string $clave, string|array $contenido): void
    {
        if (!$this->segura(true)) {
            return;
        }
        $temporal = tempnam($this->carpeta, 'tmp');
        if ($temporal === false) {
            return;
        }
        // Se escribe aparte y se renombra, para que otro pedido nunca lea un archivo a medias.
        if (@file_put_contents($temporal, $contenido) === false || !@rename($temporal, $this->ruta($clave))) {
            @unlink($temporal);
            return;
        }
        $this->podar($this->ruta($clave));
    }

    private function ruta(string $clave): string
    {
        return $this->carpeta . '/' . $clave . '.copia';
    }

    private function segura(bool $crear = false): bool
    {
        if ($crear && !is_dir($this->carpeta)) {
            @mkdir($this->carpeta, 0700, true);
        }
        if (!is_dir($this->carpeta) || is_link($this->carpeta)) {
            return false;
        }
        if (function_exists('posix_geteuid') && fileowner($this->carpeta) !== posix_geteuid()) {
            return false;
        }
        if (PHP_OS_FAMILY === 'Windows') {
            return true; // PHP dice siempre 0777 en Windows, donde la carpeta temporal ya es de cada persona
        }
        $permisos = fileperms($this->carpeta);
        return $permisos !== false && ($permisos & 0022) === 0;
    }

    /** Borra las copias más viejas (también las «.json» de versiones anteriores) hasta dejar $maxCopias; nunca la que se acaba de guardar. */
    private function podar(string $conservar): void
    {
        // Lo que dejó a medias un pedido interrumpido (otro reciente puede estar escribiéndose).
        foreach (glob($this->carpeta . '/tmp*') ?: [] as $temporal) {
            if ((int) @filemtime($temporal) < time() - 3600) {
                @unlink($temporal);
            }
        }
        $archivos = array_values(array_filter(array_merge(glob($this->carpeta . '/*.copia') ?: [], glob($this->carpeta . '/*.json') ?: []), static fn (string $a): bool => $a !== $conservar));
        if (count($archivos) < $this->maxCopias) {
            return;
        }
        usort($archivos, static fn (string $a, string $b): int => (int) @filemtime($a) <=> (int) @filemtime($b));
        foreach (array_slice($archivos, 0, count($archivos) - $this->maxCopias + 1) as $viejo) {
            @unlink($viejo);
        }
    }
}
