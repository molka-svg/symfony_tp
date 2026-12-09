<?php

namespace App\Repository;

use App\Entity\Contact;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Contact>
 */
class ContactRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contact::class);
    }

    /**
     * Vrai si un contact avec cet email a été créé après la date $since.
     */
    public function existsRecentByEmail(string $email, \DateTimeImmutable $since): bool
    {
        $result = $this->createQueryBuilder('c')
            ->select('c.id')
            ->andWhere('c.email = :email')
            ->andWhere('c.dateOfCreation > :since')
            ->setParameter('email', $email)
            ->setParameter('since', $since, Types::DATETIME_IMMUTABLE)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $result !== null;
    }

    /**
     * Liste des contacts filtrée. Chaque filtre est optionnel (null = pas de filtre).
     *
     * @return Contact[]
     */
    public function findByFilters(
        ?string $email,
        ?string $object,
        ?\DateTimeImmutable $from,
        ?\DateTimeImmutable $to,
    ): array {
        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.dateOfCreation', 'DESC');

        if ($email !== null) {
            $qb->andWhere('c.email LIKE :email')
               ->setParameter('email', '%' . addcslashes($email, '%_') . '%');
        }

        if ($object !== null) {
            $qb->andWhere('c.object LIKE :object')
               ->setParameter('object', '%' . addcslashes($object, '%_') . '%');
        }

        if ($from !== null) {
            // à partir du début de la journée "from"
            $qb->andWhere('c.dateOfCreation >= :from')
               ->setParameter('from', $from->setTime(0, 0), Types::DATETIME_IMMUTABLE);
        }

        if ($to !== null) {
            // jusqu'à la fin de la journée "to" (inclus)
            $qb->andWhere('c.dateOfCreation < :to')
               ->setParameter('to', $to->setTime(0, 0)->modify('+1 day'), Types::DATETIME_IMMUTABLE);
        }

        return $qb->getQuery()->getResult();
    }
}
