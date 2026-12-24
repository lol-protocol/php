<?php

namespace Tests\PhoneDirectory;

/** What the owner and the public view see, and the reference date. */
class CliPublicViewTest extends CliCase
{
    public function testTheOwnerSeesEverythingByDefault(): void
    {
        $this->importOldAndRecent();

        [$exitCode, $stdout] = $this->runOnDatabase('search --name=garcia');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('2 resultado(s)', $stdout);
        $this->assertStringNotContainsString('Vista pública', $stdout);
    }

    public function testThePublicViewHidesRecentDirectoriesAndSaysSo(): void
    {
        $this->importOldAndRecent();

        [$exitCode, $stdout] = $this->runOnDatabase('search --name=garcia --publico --hoy=2026-10-20');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('García López, José', $stdout);
        $this->assertStringNotContainsString('García Ruiz', $stdout);
        $this->assertStringNotContainsString('555-999-8888', $stdout);
        $this->assertStringContainsString('1 resultado(s)', $stdout);
        $this->assertStringContainsString('Vista pública: solo guías hasta 1933', $stdout);

        [, $byPhone] = $this->runOnDatabase('search --phone=555-999-8888 --publico --hoy=2026-10-20');
        $this->assertStringContainsString('0 resultado(s)', $byPhone);
    }

    public function testThePublicViewLinksNothingThatInvolvesARecentDirectory(): void
    {
        $this->importOldAndRecent();

        [$exitCode, $stdout] = $this->runOnDatabase('link --sources=es_1930_madrid,es_1975_national --publico --hoy=2026-10-20');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('0 enlace(s) propuesto(s)', $stdout);
        $this->assertStringContainsString('Vista pública', $stdout);
    }

    public function testTheLimitOfThePublicViewFollowsTheReferenceDate(): void
    {
        $this->importOldAndRecent();

        // In 2070 the 1975 directory is old enough (1975 + 92 < 2070): a visitor then sees both.
        [, $stdout] = $this->runOnDatabase('search --name=garcia --publico --hoy=2070-01-01');

        $this->assertStringContainsString('2 resultado(s)', $stdout);
        $this->assertStringContainsString('solo guías hasta 1977', $stdout);
    }

    public function testAnInvalidReferenceDateFails(): void
    {
        foreach (['2026-13-40', 'ayer', '2026-1-1'] as $date) {
            $this->assertCliRejects("search --name=x --publico --hoy={$date}", '--hoy debe ser una fecha AAAA-MM-DD', $date);
        }
    }
}
