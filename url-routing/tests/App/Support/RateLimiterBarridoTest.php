<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\RateLimiter;
use App\Support\Seguridad\RateLimiter\Barrido;

/** RateLimiter: una ventana más larga que la que recuerda se rechaza, y el barrido borra solo los archivos vencidos. */
final class RateLimiterBarridoTest extends PruebaDeRateLimiter
{
    /** What the limiter's own sweep does, which is the only way left to ask for it. */
    private function barrer(int $masViejosQue = RateLimiter::VENTANA_MAXIMA): int
    {
        return (new Barrido(sys_get_temp_dir() . '/rate_limit_', sys_get_temp_dir() . '/rate_limit-sweep'))->barrer($masViejosQue);
    }


    public function testAWindowLongerThanTheOneItRemembersIsRefused(): void
    {
        $limiter = RateLimiter::getInstance();

        foreach ([RateLimiter::VENTANA_MAXIMA + 1, 86400, -1] as $ventana) {
            try {
                $limiter->isAllowed($this->uniqueIp(), 5, $ventana);
                $this->fail("a window of {$ventana} s must be refused");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString((string)$ventana, $e->getMessage());
            }
        }
        $this->assertTrue($limiter->isAllowed($this->uniqueIp(), 5, RateLimiter::VENTANA_MAXIMA), 'the longest one is fine');
    }

    /**
     * The sweep must never delete the file of a client who is still inside the longest window: that would
     * give them back all their requests. A file nobody has touched for as long as the window is, by
     * definition, one whose requests have all left it.
     */
    public function testTheSweepKeepsTheFileOfAClientStillInsideTheLongestWindow(): void
    {
        $limiter = RateLimiter::getInstance();
        $ip = $this->uniqueIp();
        $file = sys_get_temp_dir() . '/rate_limit_' . hash('sha256', $ip);

        $this->assertTrue($limiter->isAllowed($ip, 1, RateLimiter::VENTANA_MAXIMA));
        $this->assertFalse($limiter->isAllowed($ip, 1, RateLimiter::VENTANA_MAXIMA));

        // Their only request was made almost one window ago: still counted, so the file must survive the sweep
        file_put_contents($file, json_encode([time() - (RateLimiter::VENTANA_MAXIMA - 30)]));
        touch($file, time() - (RateLimiter::VENTANA_MAXIMA - 30));
        $this->barrer();
        $this->assertFileExists($file);
        $this->assertFalse($limiter->isAllowed($ip, 1, RateLimiter::VENTANA_MAXIMA), 'and they are still limited');

        // Once the request is older than the window, the file may go and nothing is lost
        touch($file, time() - (RateLimiter::VENTANA_MAXIMA + 30));
        $this->barrer();
        $this->assertFileDoesNotExist($file);
        $this->assertTrue($limiter->isAllowed($ip, 1, RateLimiter::VENTANA_MAXIMA));
    }

    /** Files of clients that stopped coming are deleted; recent ones and files that are not the limiter's stay. */
    public function testSweepDeletesOnlyStaleLimiterFiles(): void
    {
        $dir = sys_get_temp_dir();
        $stale = $dir . '/rate_limit_' . hash('sha256', 'stale-' . uniqid());
        $fresh = $dir . '/rate_limit_' . hash('sha256', 'fresh-' . uniqid());
        $foreign = $dir . '/rate_limit_notes-' . uniqid();
        $other = $dir . '/other_' . hash('sha256', 'other-' . uniqid());
        array_push($this->filesToClean, $stale, $fresh, $foreign, $other);
        foreach ([$stale, $fresh, $foreign, $other] as $file) {
            file_put_contents($file, '[]');
        }
        touch($stale, time() - 7200);
        touch($foreign, time() - 7200);
        touch($other, time() - 7200);

        $deleted = $this->barrer();

        $this->assertGreaterThanOrEqual(1, $deleted);
        $this->assertFileDoesNotExist($stale);
        $this->assertFileExists($fresh, 'someone who asked a moment ago keeps their window');
        $this->assertFileExists($foreign, 'a file that is not named like the limiter\'s is not its business');
        $this->assertFileExists($other);
    }

    public function testSweepHonoursTheAgeItIsGiven(): void
    {
        $file = sys_get_temp_dir() . '/rate_limit_' . hash('sha256', 'age-' . uniqid());
        $this->filesToClean[] = $file;
        file_put_contents($file, '[]');
        touch($file, time() - 120);

        $this->barrer(3600);
        $this->assertFileExists($file, 'two minutes is not stale for an hour');

        $this->barrer(60);
        $this->assertFileDoesNotExist($file);
    }
}
