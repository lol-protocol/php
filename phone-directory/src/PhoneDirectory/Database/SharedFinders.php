<?php

namespace PhoneDirectory\Database;

/**
 * Las búsquedas que personas y empresas hacen igual, para EntityPDODatabase: por calle y todas, ordenadas por el nombre
 * de cada tabla. Devuelven solo lo que quien lee puede ver (queryShown).
 *
 * @template TEntity of object
 */
trait SharedFinders
{
    /** La columna con el nombre de la persona o de la empresa: el orden de los resultados. */
    abstract protected function nameColumn(): string;

    /** @return list<TEntity> */
    public function findByStreet(string $street, ?int $limit = null, int $offset = 0): array
    {
        return $this->queryContaining('street_folded', $street, 'street, ' . $this->nameColumn(), $limit, $offset);
    }

    /** @return list<TEntity> */
    public function getAll(?int $limit = null, int $offset = 0): array
    {
        return $this->queryShown('1 = 1', [], $this->nameColumn(), $limit, $offset);
    }
}
