<?php

namespace PhoneDirectory\Database;

/**
 * Marking a business publishable and taking the mark back (owner only), for JuridicalEntityPDODatabase.
 *
 * @phpstan-import-type Row from EntityPDODatabase
 * @phpstan-import-type SqlParams from EntityPDODatabase
 */
trait PublishableMarks
{
    /**
     * Says that this business may be shown to a visitor although its name holds a given name ("Farmacia Rosa",
     * "Hotel Azucena": a flower), which Privacy would otherwise hide as a living person's. A wrong mark
     * publishes a living person's name, address and phone number, so it asks for what a second person needs to
     * check it: where it was checked ($evidence: the business's registration, a sign, a directory's own text).
     *
     * Only the owner of the database can do this: a database opened for visitors refuses. insert() and update()
     * never touch the mark.
     *
     * @return bool false when there is no such business
     * @throws \LogicException If this database was opened for visitors
     * @throws \InvalidArgumentException If $evidence is empty or too long
     */
    public function markPublishable(int $id, string $evidence): bool
    {
        $this->requireOwner('mark a business publishable');
        $evidence = $this->checkedEvidence($evidence, 'Say where it was checked that this is not a person\'s name (the registration, a sign): without it nobody can check the mark');
        $this->validateEntityId($id);

        return $this->updateColumns($id, ['publishable_evidence' => $evidence]);
    }

    /**
     * Takes the mark back: the business goes back to being judged by its name.
     *
     * @return bool false when there is no such business
     * @throws \LogicException If this database was opened for visitors
     */
    public function clearPublishable(int $id): bool
    {
        $this->requireOwner('take back a publishable mark');
        $this->validateEntityId($id);

        return $this->updateColumns($id, ['publishable_evidence' => null]);
    }

    /**
     * Where it was checked that this business is not a person's name, or null when it is not marked. The text is
     * not part of the entity, so it is only for the owner.
     *
     * @throws \LogicException If this database was opened for visitors
     */
    public function getPublishableEvidence(int $id): ?string
    {
        $this->requireOwner('read the evidence of a publishable mark');

        $row = $this->findOneById($id);

        return isset($row['publishable_evidence']) ? (string) $row['publishable_evidence'] : null;
    }
}
