<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;

/** The two databases moved to PhoneDirectory\Database: the old names still work, as deprecated aliases. */
class MovedDatabaseNamesTest extends TestCase
{
    public function testTheOldNamesAreAliasesOfTheNewClasses(): void
    {
        $this->assertTrue(class_exists(\PhoneDirectory\PhoneDirectoryPDODatabase::class));
        $this->assertTrue(class_exists(\PhoneDirectory\JuridicalEntityPDODatabase::class));

        $natural = new \PhoneDirectory\PhoneDirectoryPDODatabase('sqlite::memory:');
        $this->assertInstanceOf(\PhoneDirectory\Database\PhoneDirectoryPDODatabase::class, $natural);

        $juridical = new \PhoneDirectory\JuridicalEntityPDODatabase('sqlite::memory:');
        $this->assertInstanceOf(\PhoneDirectory\Database\JuridicalEntityPDODatabase::class, $juridical);
    }

    public function testTheNewClassesLiveNextToTheOtherDatabases(): void
    {
        foreach ([\PhoneDirectory\Database\PhoneDirectoryPDODatabase::class, \PhoneDirectory\Database\JuridicalEntityPDODatabase::class] as $class) {
            $this->assertSame('PhoneDirectory\\Database', (new \ReflectionClass($class))->getNamespaceName());
            $this->assertTrue(is_subclass_of($class, \PhoneDirectory\Database\EntityPDODatabase::class), $class);
        }
    }
}
