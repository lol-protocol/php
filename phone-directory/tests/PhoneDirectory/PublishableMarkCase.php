<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Privacy;

/** Loads the recent businesses the publishable-mark tests mark. */
abstract class PublishableMarkCase extends TestCase
{
    use TestDatabases;

    protected const RECENT = 'es_1975_national';

    /** @return array{JuridicalEntityPDODatabase, JuridicalEntityPDODatabase, int} [visitor, owner, the id of Farmacia Rosa] */
    protected function loaded(string $dsn, ?string $user, ?string $password): array
    {
        self::emptyDatabase($dsn, $user, $password);

        $owner = new JuridicalEntityPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $owner->createTable();
        $owner->insert(new JuridicalEntity(businessName: 'Panadería Juan Pérez', street: 'Calle Luna 1', countryCode: 'ES', sourceDirectoryId: self::RECENT));
        $id = $owner->insert(new JuridicalEntity(
            businessName: 'Farmacia Rosa',
            street: 'Calle Mayor 12',
            businessType: 'farmacia',
            phoneNumber: '555-0100',
            countryCode: 'ES',
            sourceDirectoryId: self::RECENT
        ));

        return [new JuridicalEntityPDODatabase($dsn, $user, $password, Privacy::forVisitors(new \DateTimeImmutable('2026-10-20'))), $owner, $id];
    }
}
