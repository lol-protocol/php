<?php

namespace Tests\Chat\Inflection;

use DefamatoryContentReview\Chat\Inflection\Support\PluralForms;
use PHPUnit\Framework\TestCase;

class PluralFormsTest extends TestCase
{
    public function testKeepsTheWordAddsItsPluralsAndDropsRepeats(): void
    {
        $forms = PluralForms::of(['casa', 'casas'], static fn(string $w): array => [$w . 's', 'casas']);

        $this->assertSame(['casa', 'casas', 'casass'], $forms);
    }

    public function testWithoutPluralsOnlyTheSingularsRemain(): void
    {
        $this->assertSame(['a'], PluralForms::of(['a'], static fn(string $w): array => []));
    }
}
