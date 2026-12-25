<?php

namespace Tests\PhoneDirectory;

/** What the database of people and the one of businesses do the same: connecting, inserting, reading, deleting and counting. */
trait CommonDatabaseTests
{
    /** @return list<object> three different entities of this database */
    abstract protected static function threeEntities(): array;

    /** An entity of the other database. */
    abstract protected static function foreignEntity(): object;

    public function testDatabaseConnection(): void
    {
        $this->assertTrue($this->database->isConnected());
    }

    public function testFindByIdReturnsNullWhenMissing(): void
    {
        $this->assertNull($this->database->findById(999));
    }

    public function testGetAll(): void
    {
        foreach (self::threeEntities() as $entity) {
            $this->database->insert($entity);
        }

        $this->assertCount(3, $this->database->getAll());
    }

    public function testInsertBatch(): void
    {
        $this->assertEquals(3, $this->database->insertBatch(self::threeEntities()));
        $this->assertEquals(3, $this->database->count());
    }

    public function testInsertBatchCountReflectsOnlyMatchingEntityType(): void
    {
        // A mistakenly mixed-type array must not be counted as if every row were inserted.
        [$first, , $third] = self::threeEntities();

        $this->assertEquals(2, $this->database->insertBatch([$first, self::foreignEntity(), $third]));
        $this->assertEquals(2, $this->database->count());
    }

    public function testUpdateWithoutIdThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->database->update(self::threeEntities()[0]);
    }

    public function testDelete(): void
    {
        $id = $this->database->insert(self::threeEntities()[0]);
        $this->assertEquals(1, $this->database->count());

        $this->assertTrue($this->database->delete($id));
        $this->assertEquals(0, $this->database->count());
        $this->assertNull($this->database->findById($id));
    }

    public function testCount(): void
    {
        $this->assertEquals(0, $this->database->count());

        foreach (self::threeEntities() as $i => $entity) {
            $this->database->insert($entity);
            $this->assertEquals($i + 1, $this->database->count());
        }
    }

    public function testClearDatabase(): void
    {
        $this->database->insertBatch(self::threeEntities());
        $this->assertEquals(3, $this->database->count());

        $this->assertTrue($this->database->clear());
        $this->assertEquals(0, $this->database->count());
    }
}
