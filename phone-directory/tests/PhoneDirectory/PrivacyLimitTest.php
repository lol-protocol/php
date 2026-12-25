<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProvider;
use PhoneDirectory\Privacy;

/** The year limit and which directories it hides. */
class PrivacyLimitTest extends PrivacyCase
{
    /** @return array<string, array{string, int}> [today, latest publishable year] */
    public static function limits(): array
    {
        return [
            'hoy' => ['2026-10-20', 1933],
            'primer día del año' => ['2026-01-01', 1933],
            'último día del año' => ['2026-12-31', 1933],
            'el año siguiente' => ['2027-01-01', 1934],
            'bisiesto' => ['2028-02-29', 1935],
        ];
    }

    #[DataProvider('limits')]
    public function testTheLimitMovesOneYearPerYear(string $today, int $latest): void
    {
        $privacy = Privacy::forVisitors(new \DateTimeImmutable($today));

        $this->assertSame($latest, $privacy->latestPublishableYear());
        $this->assertTrue($privacy->hidesLiving());
    }

    public function testTheConstantsAreTheOnesTheRuleIsBuiltOn(): void
    {
        $this->assertSame(110, Privacy::LIVING_YEARS);
        $this->assertSame(18, Privacy::MINIMUM_SUBSCRIBER_AGE);
    }

    /** Y - 18 + 110 must be strictly in the past: the last year the rule allows is this year - 93. */
    public function testTheBoundaryYearIsHiddenAndTheOneBeforeItIsNot(): void
    {
        $privacy = Privacy::forVisitors(new \DateTimeImmutable('2026-10-20'));

        $this->assertTrue($privacy->allows(self::entry('custom_1933_madrid')));
        $this->assertTrue($privacy->mayBeAlive(self::entry('custom_1934_madrid')));
        $this->assertTrue($privacy->mayBeAlive(self::entry('custom_1975_madrid')));
        $this->assertTrue($privacy->allows(self::entry('custom_1900_madrid')));
    }

    public function testTheCatalogsYearsDecideTheirDirectories(): void
    {
        $privacy = Privacy::forVisitors(new \DateTimeImmutable('2026-10-20'));

        $this->assertTrue($privacy->allows(self::entry('es_1930_madrid')), '1930 is before the limit');
        $this->assertTrue($privacy->allows(self::entry('us_1878_ny')));
        $this->assertTrue($privacy->mayBeAlive(self::entry('es_1975_national')), '1975 is not');
    }

    /** Nothing says how old these people are, and a mistake publishes a phone number: hide them. */
    public function testAnEntryWhoseDirectoryHasNoKnownYearIsHidden(): void
    {
        $privacy = Privacy::forVisitors(new \DateTimeImmutable('2026-10-20'));

        $this->assertTrue($privacy->mayBeAlive(self::entry(null)));
        $this->assertTrue($privacy->mayBeAlive(self::entry('')));
        $this->assertTrue($privacy->mayBeAlive(self::entry('mi_guia_sin_anio')));
        $this->assertTrue($privacy->mayBeAlive(self::entry('guia_12345_x')), 'digits that are not a year');
    }

    /** The SQL of a database leaves rows out with these two lists: a directory of exactly the limit year must be in the shown one. */
    public function testACatalogDirectoryOfTheLimitYearIsShownAndNotHidden(): void
    {
        $limit = Privacy::forVisitors(new \DateTimeImmutable('2023-06-01'));
        $yearBefore = Privacy::forVisitors(new \DateTimeImmutable('2022-06-01'));

        $this->assertSame(1930, $limit->latestPublishableYear());
        $this->assertContains('es_1930_madrid', $limit->shownCatalogDirectories());
        $this->assertNotContains('es_1930_madrid', $limit->hiddenCatalogDirectories());
        $this->assertNotContains('es_1930_madrid', $yearBefore->shownCatalogDirectories());
        $this->assertContains('es_1930_madrid', $yearBefore->hiddenCatalogDirectories());
    }

    public function testNothingIsHiddenFromTheOwnerNorListedAsShown(): void
    {
        $this->assertSame([], Privacy::forOwner()->hiddenCatalogDirectories());
        $this->assertSame([], Privacy::forOwner()->shownCatalogDirectories());
    }
}
