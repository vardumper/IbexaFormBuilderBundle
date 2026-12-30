<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Repository;

use DateTimeInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;
use vardumper\IbexaFormBuilderBundle\Entity\FormSubmission;

/** @extends ServiceEntityRepository<FormSubmission> */
class FormSubmissionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FormSubmission::class);
    }

    /** @return FormSubmission[] */
    public function findByContentId(int $contentId): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.contentId = :contentId')
            ->setParameter('contentId', $contentId)
            ->orderBy('s.submittedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * All submissions matching the filters, newest first. Sorting and
     * pagination happen in the controller: "Form Name" lives in Ibexa
     * content, not in this table, so it cannot be ordered in DQL.
     *
     * @return FormSubmission[]
     */
    public function findFiltered(?int $contentId = null, ?DateTimeInterface $dateFrom = null, ?DateTimeInterface $dateTo = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->orderBy('s.submittedAt', 'DESC');

        if ($contentId !== null) {
            $qb->andWhere('s.contentId = :contentId')
                ->setParameter('contentId', $contentId);
        }

        if ($dateFrom !== null) {
            $qb->andWhere('s.submittedAt >= :dateFrom')
                ->setParameter('dateFrom', $dateFrom);
        }

        if ($dateTo !== null) {
            $qb->andWhere('s.submittedAt <= :dateTo')
                ->setParameter('dateTo', $dateTo);
        }

        return $qb->getQuery()->getResult();
    }
}
