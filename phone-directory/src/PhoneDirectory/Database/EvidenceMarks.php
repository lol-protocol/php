<?php

namespace PhoneDirectory\Database;

/**
 * Lo que comparten las marcas con evidencia (fallecido, publicable): solo el dueño las pone, la evidencia es breve
 * y se guardan en columnas de una fila existente. Lo usan DeathMarks y PublishableMarks, por EntityPDODatabase.
 */
trait EvidenceMarks
{
    /** @throws \LogicException If this database was opened for visitors */
    protected function requireOwner(string $action): void
    {
        if ($this->privacy->hidesLiving()) {
            throw new \LogicException("A database opened for visitors cannot {$action}: open it with Privacy::forOwner()");
        }
    }

    /**
     * The evidence of a mark, trimmed.
     *
     * @throws \InvalidArgumentException If it is empty (with $whenEmpty as the message) or too long
     */
    protected function checkedEvidence(string $evidence, string $whenEmpty): string
    {
        $evidence = trim($evidence);
        if ($evidence === '') {
            throw new \InvalidArgumentException($whenEmpty);
        }
        if (mb_strlen($evidence) > self::MAX_EVIDENCE_LENGTH) {
            throw new \InvalidArgumentException('The evidence is longer than ' . self::MAX_EVIDENCE_LENGTH . ' characters: say where it is, do not copy it');
        }

        return $evidence;
    }

    /**
     * Takes a mark back: empties its columns.
     *
     * @param list<string> $columns
     * @return bool false when there is no such row
     * @throws \LogicException If this database was opened for visitors
     */
    protected function clearMark(int $id, string $action, array $columns): bool
    {
        $this->requireOwner($action);
        $this->validateEntityId($id);

        return $this->updateColumns($id, array_fill_keys($columns, null));
    }

    /**
     * The evidence stored in $column, or null when the row is not marked or does not exist.
     *
     * @throws \LogicException If this database was opened for visitors
     */
    protected function evidenceOf(int $id, string $action, string $column): ?string
    {
        $this->requireOwner($action);
        $row = $this->findOneById($id);

        return $row === null ? null : RowValues::nullableString($row, $column);
    }

    /**
     * Sets columns of one row, and updated_at. $set maps column => parameter value (null writes NULL).
     *
     * @param array<string, string|int|null> $set
     * @return bool false when there is no such row
     */
    protected function updateColumns(int $id, array $set): bool
    {
        if ($this->findOneById($id) === null) {
            return false;
        }

        $assignments = [];
        $params = [':id' => $id];
        foreach ($set as $column => $value) {
            $assignments[] = "{$column} = :{$column}";
            $params[":{$column}"] = $value;
        }

        $stmt = $this->connection()->prepare('UPDATE ' . $this->getTableName() . ' SET ' . implode(', ', $assignments) . ', updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute($params);

        return true;
    }
}
