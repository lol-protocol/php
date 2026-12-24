<?php

namespace Tests\Chat\Inflection;

use DefamatoryContentReview\Chat\Inflection\Support\Endings;
use PHPUnit\Framework\TestCase;

class EndingsTest extends TestCase
{
    public function testAddsEachEndingToTheStemInOrderAndKeepsRepeats(): void
    {
        $this->assertSame(['idioty', 'idiot', 'idioty'], Endings::on('idiot', ['y', '', 'y']));
        $this->assertSame([], Endings::on('idiot', []));
    }
}
