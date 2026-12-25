<?php

declare(strict_types=1);

namespace Tests\App\Support;

use PHPUnit\Framework\TestCase;

/**
 * Apache's public/.htaccess applies to what PHP answers too: it must not replace a header the application sends, nor give
 * a page an expiry of its own. The CI runs nginx only, so this reads the file.
 */
final class HtaccessTest extends TestCase
{
    private const RAIZ = __DIR__ . '/../../..';

    public function testItSetsNoHeaderDifferentFromTheOneTheApplicationSends(): void
    {
        $aplicacion = (string)file_get_contents(self::RAIZ . '/src/Support/Seguridad/HttpSecurityHeaders.php');
        preg_match_all('/^\s*Header set ([\w-]+) "([^"]*)"/m', self::htaccess(), $puestas, PREG_SET_ORDER);
        $this->assertNotEmpty($puestas);
        foreach ($puestas as [, $nombre, $valor]) {
            $this->assertStringContainsString("{$nombre}: {$valor}", $aplicacion, $nombre);
        }
    }

    public function testOnlyFilesGetAnExpiry(): void
    {
        $this->assertDoesNotMatchRegularExpression('/^\s*(ExpiresDefault|ExpiresByType\s+(text\/html|application\/(json|xml))|ExpiresByType\s+text\/(plain|xml))\b/m', self::htaccess());
    }

    private static function htaccess(): string
    {
        return (string)file_get_contents(self::RAIZ . '/public/.htaccess');
    }
}
