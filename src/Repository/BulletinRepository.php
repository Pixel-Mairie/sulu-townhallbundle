<?php

namespace Pixel\TownHallBundle\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use Pixel\TownHallBundle\Entity\Bulletin;
use Sulu\Component\SmartContent\Orm\DataProviderRepositoryInterface;
use Sulu\Component\SmartContent\Orm\DataProviderRepositoryTrait;

class BulletinRepository extends EntityRepository implements DataProviderRepositoryInterface
{
    use DataProviderRepositoryTrait;

    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct($em, new ClassMetadata(Bulletin::class));
    }

    /**
     * Bulletins actifs dont la date est comprise dans la période donnée, du plus récent au plus ancien.
     * Sans période, tous les bulletins actifs sont concernés.
     *
     * @return Bulletin[]
     */
    public function findActiveByPeriod(?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null, int $limit = 0, int $offset = 0): array
    {
        $queryBuilder = $this->createActiveByPeriodQueryBuilder($from, $to)
            ->addSelect("document", "cover")
            ->leftJoin("bulletin.document", "document")
            ->leftJoin("bulletin.cover", "cover")
            ->orderBy("bulletin.dateBulletin", "DESC")
            ->addOrderBy("bulletin.title", "ASC");

        if ($limit > 0) {
            $queryBuilder
                ->setFirstResult($offset)
                ->setMaxResults($limit);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function countActiveByPeriod(?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null): int
    {
        return (int) $this->createActiveByPeriodQueryBuilder($from, $to)
            ->select("COUNT(bulletin.id)")
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Années la plus ancienne et la plus récente parmi les bulletins actifs.
     *
     * @return array{min: int, max: int}|null
     */
    public function findYearBounds(): ?array
    {
        $bounds = $this->createQueryBuilder("bulletin")
            ->select("MIN(bulletin.dateBulletin) AS minDate", "MAX(bulletin.dateBulletin) AS maxDate")
            ->where("bulletin.state = :state")
            ->setParameter("state", true)
            ->getQuery()
            ->getSingleResult();

        if (! $bounds['minDate']) {
            return null;
        }

        return [
            'min' => (int) substr((string) $bounds['minDate'], 0, 4),
            'max' => (int) substr((string) $bounds['maxDate'], 0, 4),
        ];
    }

    private function createActiveByPeriodQueryBuilder(?\DateTimeImmutable $from, ?\DateTimeImmutable $to): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder("bulletin")
            ->where("bulletin.state = :state")
            ->setParameter("state", true);

        if ($from) {
            $queryBuilder
                ->andWhere("bulletin.dateBulletin >= :from")
                ->setParameter("from", $from);
        }

        if ($to) {
            $queryBuilder
                ->andWhere("bulletin.dateBulletin <= :to")
                ->setParameter("to", $to);
        }

        return $queryBuilder;
    }

    /**
     * @param string $alias
     * @param string $locale
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    protected function append(QueryBuilder $queryBuilder, $alias, $locale, $options = []): array
    {
        $queryBuilder->andWhere($alias . '.state = :state');

        return [
            'state' => true,
        ];
    }

    /**
     * @param string $alias
     * @param string $locale
     */
    public function appendJoins(QueryBuilder $queryBuilder, $alias, $locale): void
    {
        //$queryBuilder->addSelect('category')->leftJoin($alias . '.category', 'category');
        //$queryBuilder->addSelect($alias.'.category');
    }

    /**
     * @param string $alias
     * @return string
     */
    public function appendCategoriesRelation(QueryBuilder $queryBuilder, $alias)
    {
        return $alias . '.category';
        //$queryBuilder->addSelect($alias.'.category');
    }
}
