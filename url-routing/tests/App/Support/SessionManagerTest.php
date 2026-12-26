<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\SessionManager;
use PHPUnit\Framework\TestCase;

class SessionManagerTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testSetCsrfTokenGeneratesAndPersistsToken(): void
    {
        $manager = SessionManager::getInstance();

        $token = $manager->crearTokenCsrf();

        $this->assertNotEmpty($token);
        $this->assertSame($token, $_SESSION['csrf_token']);
        // Calling it again must not rotate the token mid-session.
        $this->assertSame($token, $manager->crearTokenCsrf());
    }

    public function testGetCsrfTokenReturnsNullWhenUnset(): void
    {
        $this->assertNull(SessionManager::getInstance()->tokenCsrf());
    }

    public function testValidateCsrfTokenAcceptsMatchingToken(): void
    {
        $manager = SessionManager::getInstance();
        $token = $manager->crearTokenCsrf();

        $this->assertTrue($manager->validarTokenCsrf($token));
    }

    public function testValidateCsrfTokenRejectsWrongToken(): void
    {
        $manager = SessionManager::getInstance();
        $manager->crearTokenCsrf();

        $this->assertFalse($manager->validarTokenCsrf('not-the-token'));
    }

    public function testValidateCsrfTokenRejectsWhenNoTokenStored(): void
    {
        $this->assertFalse(SessionManager::getInstance()->validarTokenCsrf('anything'));
    }

    public function testGetInstanceReturnsSameInstance(): void
    {
        $this->assertSame(SessionManager::getInstance(), SessionManager::getInstance());
    }

    public function testResumeDoesNothingForARequestWithoutTheSessionCookie(): void
    {
        $original = $_COOKIE;
        $_COOKIE = [];
        try {
            SessionManager::getInstance()->resume();

            $this->assertSame(PHP_SESSION_NONE, session_status(), 'no cookie, no session');
        } finally {
            $_COOKIE = $original;
        }
    }

    /**
     * The unit tests fill $_SESSION by hand. If asegurarIniciada() opened a real session there, it would replace what
     * they set up and leave a file behind on every run.
     */
    public function testEnsureStartedDoesNotOpenASessionOnTheBareCommandLine(): void
    {
        $this->assertSame('cli', PHP_SAPI);
        $this->assertArrayNotHasKey('REQUEST_METHOD', $_SERVER);
        $_SESSION = ['puesto_a_mano' => 1];

        SessionManager::getInstance()->asegurarIniciada();

        $this->assertSame(PHP_SESSION_NONE, session_status());
        $this->assertSame(['puesto_a_mano' => 1], $_SESSION, 'what the test put there is untouched');
    }
}
