<?php

declare(strict_types=1);

namespace App\Support\Web;

use App\Support\Rutas\Router;
use App\Support\Web\Enlaces\Listados;
use App\Support\Web\Enlaces\Lugares;

class UrlHelper
{
    use Lugares;
    use Listados;

    private Router $router;

    public function __construct(Router $router)
    {
        $this->router = $router;
    }

    public function enlace(string $tipo, int|string $id): string
    {
        if (!ctype_digit((string) $id)) {
            throw new \InvalidArgumentException("Id no numerico para {$tipo}: {$id}");
        }

        $largo = $this->router->largoDelTipo($tipo);

        if ($largo === null) {
            throw new \InvalidArgumentException("Tipo desconocido: {$tipo}");
        }

        if (strlen((string) $id) > $largo) {
            throw new \InvalidArgumentException("Id demasiado largo para {$tipo} ({$largo} digitos): {$id}");
        }

        return '/' . str_pad((string) $id, $largo, '0', STR_PAD_LEFT) . '/';
    }

    public function accion(string $tipo, int|string $id, int|string $codigo): string
    {
        return rtrim($this->enlace($tipo, $id), '/') . '/' . $codigo . '/';
    }

    /**
     * Escapes text for HTML (also inside quoted attributes). Needs no state, so it is static. A byte that is not
     * valid UTF-8 becomes U+FFFD: without ENT_SUBSTITUTE the whole text would come out empty.
     */
    public static function escapar(mixed $text): string
    {
        return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @deprecated since 2026-11-07: use the static UrlHelper::escapar(). The global esc() no longer goes
     *             through the ServiceLocator and this method; it stays as a reference.
     */
    public function esc(mixed $text): string
    {
        return self::escapar($text);
    }
}
