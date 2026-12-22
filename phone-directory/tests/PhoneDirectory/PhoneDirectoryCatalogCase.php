<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\PhoneDirectoryCatalog;

/** Fixture of the PhoneDirectoryCatalog tests. */
abstract class PhoneDirectoryCatalogCase extends TestCase
{
    protected PhoneDirectoryCatalog $catalog;

    protected function setUp(): void
    {
        $this->catalog = new PhoneDirectoryCatalog();
    }
}
