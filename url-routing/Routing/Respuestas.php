<?php

declare(strict_types=1);

namespace App\Routing;

use App\Support\Web\ErrorPage;
use App\Support\Nucleo\Logger;
use App\Support\Nucleo\Textos;

/** The pages the router answers with when nothing matches or something fails. */
final class Respuestas
{
    /**
     * @param list<string> $segments
     * @param array<string, mixed> $config
     */
    public static function noEncontrada(array $segments, array $config): string
    {
        http_response_code(404);

        return ErrorPage::page(404, Textos::t('error.404'), Pista::de($segments, $config) ?? '');
    }

    /**
     * The detail can carry SQL, class names or connection info: it goes to the log, and only reaches the response when
     * DEBUG is on.
     */
    public static function error(string $detail): string
    {
        Logger::getInstance()->error('Request failed', ['detail' => $detail]);
        http_response_code(500);

        $debug = defined('DEBUG_MODE') && DEBUG_MODE;
        return ErrorPage::page(500, $debug ? $detail : Textos::t('error.500'));
    }
}
