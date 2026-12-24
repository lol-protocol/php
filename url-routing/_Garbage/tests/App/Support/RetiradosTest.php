<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\AccessPolicy;
use App\Support\Seguridad\SessionManager;
use App\Support\Web\ErrorPage;
use PHPUnit\Framework\TestCase;

/** What tested isValid() (SessionManagerTest) and CUERPO_404 (ErrorPageTest). */
class RetiradosTest extends TestCase
{
    public function testIsValidReturnsTrueWithinTimeout(): void
    {
        $_SESSION['_session_started'] = time();

        $this->assertTrue(SessionManager::getInstance()->isValid());
    }

    public function testTheDeprecatedConstantIsStillTheBareBody(): void
    {
        $this->assertSame(AccessPolicy::CUERPO_404, ErrorPage::cuerpo(404, ErrorPage::NO_ENCONTRADA), 'the deprecated constant is still the bare body');
    }
}
