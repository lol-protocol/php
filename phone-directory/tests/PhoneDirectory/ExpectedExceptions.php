<?php

namespace Tests\PhoneDirectory;

/** Checking that a call is refused when a test has more to look at than expectException() allows: several calls, or what is left after. */
trait ExpectedExceptions
{
    /**
     * The call throws that exception, which is returned to look at its message. The check is made outside the try on
     * purpose: PHPUnit's own failure is a \RuntimeException, so a fail() inside it would pass for the expected one.
     *
     * @param class-string<\Throwable> $exception
     */
    protected function assertThrows(string $exception, \Closure $call, string $case = ''): \Throwable
    {
        $thrown = null;
        try {
            $call();
        } catch (\Throwable $e) {
            $thrown = $e;
        }
        $this->assertInstanceOf($exception, $thrown, $case);

        return $thrown;
    }
}
