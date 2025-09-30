<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CourierRate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * Repository for CourierRate entity
 *
 * @extends ServiceEntityRepository<CourierRate>
 */
class CourierRateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CourierRate::class);
    }

    /**
     * Save a courier rate
     */
    public function save(CourierRate $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a courier rate
     */
    public function remove(CourierRate $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find cached rate by parameters
     */
    public function findCachedRate(
        string $courierCode,
        string $serviceType,
        string $fromPostalCode,
        string $toPostalCode,
        string $weight,
        ?array $dimensions = null
    ): ?CourierRate {
        $qb = $this->createQueryBuilder('cr')
            ->andWhere('cr.courierCode = :courier')
            ->andWhere('cr.serviceType = :service')
            ->andWhere('cr.fromPostalCode = :from')
            ->andWhere('cr.toPostalCode = :to')
            ->andWhere('cr.weight = :weight')
            ->andWhere('cr.validUntil > :now')
            ->setParameter('courier', $courierCode)
            ->setParameter('service', $serviceType)
            ->setParameter('from', $fromPostalCode)
            ->setParameter('to', $toPostalCode)
            ->setParameter('weight', $weight)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('cr.createdAt', 'DESC')
            ->setMaxResults(1);

        if ($dimensions !== null) {
            $qb->andWhere('cr.dimensions = :dimensions')
               ->setParameter('dimensions', json_encode($dimensions));
        } else {
            $qb->andWhere('cr.dimensions IS NULL');
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Find rates by courier and route
     *
     * @return CourierRate[]
     */
    public function findByRoute(
        string $courierCode,
        string $fromPostalCode,
        string $toPostalCode,
        bool $onlyValid = true
    ): array {
        $qb = $this->createQueryBuilder('cr')
            ->andWhere('cr.courierCode = :courier')
            ->andWhere('cr.fromPostalCode = :from')
            ->andWhere('cr.toPostalCode = :to')
            ->setParameter('courier', $courierCode)
            ->setParameter('from', $fromPostalCode)
            ->setParameter('to', $toPostalCode)
            ->orderBy('cr.price', 'ASC');

        if ($onlyValid) {
            $qb->andWhere('cr.validUntil > :now')
               ->setParameter('now', new \DateTimeImmutable());
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Find cheapest rate for route
     */
    public function findCheapestRate(
        string $fromPostalCode,
        string $toPostalCode,
        string $weight,
        ?array $dimensions = null
    ): ?CourierRate {
        $qb = $this->createQueryBuilder('cr')
            ->andWhere('cr.fromPostalCode = :from')
            ->andWhere('cr.toPostalCode = :to')
            ->andWhere('cr.weight = :weight')
            ->andWhere('cr.validUntil > :now')
            ->andWhere('cr.isAvailable = :available')
            ->setParameter('from', $fromPostalCode)
            ->setParameter('to', $toPostalCode)
            ->setParameter('weight', $weight)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('available', true)
            ->orderBy('cr.price', 'ASC')
            ->setMaxResults(1);

        if ($dimensions !== null) {
            $qb->andWhere('cr.dimensions = :dimensions')
               ->setParameter('dimensions', json_encode($dimensions));
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Find fastest rate for route
     */
    public function findFastestRate(
        string $fromPostalCode,
        string $toPostalCode,
        string $weight,
        ?array $dimensions = null
    ): ?CourierRate {
        // This is a simplified approach - in reality, you'd have delivery time as a sortable field
        $qb = $this->createQueryBuilder('cr')
            ->andWhere('cr.fromPostalCode = :from')
            ->andWhere('cr.toPostalCode = :to')
            ->andWhere('cr.weight = :weight')
            ->andWhere('cr.validUntil > :now')
            ->andWhere('cr.isAvailable = :available')
            ->setParameter('from', $fromPostalCode)
            ->setParameter('to', $toPostalCode)
            ->setParameter('weight', $weight)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('available', true)
            ->orderBy('cr.serviceType', 'DESC') // Assuming express > standard
            ->addOrderBy('cr.price', 'ASC')
            ->setMaxResults(1);

        if ($dimensions !== null) {
            $qb->andWhere('cr.dimensions = :dimensions')
               ->setParameter('dimensions', json_encode($dimensions));
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Compare rates for multiple couriers
     *
     * @param string[] $courierCodes
     * @return CourierRate[]
     */
    public function compareRates(
        array $courierCodes,
        string $fromPostalCode,
        string $toPostalCode,
        string $weight,
        ?array $dimensions = null
    ): array {
        $qb = $this->createQueryBuilder('cr')
            ->andWhere('cr.courierCode IN (:couriers)')
            ->andWhere('cr.fromPostalCode = :from')
            ->andWhere('cr.toPostalCode = :to')
            ->andWhere('cr.weight = :weight')
            ->andWhere('cr.validUntil > :now')
            ->andWhere('cr.isAvailable = :available')
            ->setParameter('couriers', $courierCodes)
            ->setParameter('from', $fromPostalCode)
            ->setParameter('to', $toPostalCode)
            ->setParameter('weight', $weight)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('available', true)
            ->orderBy('cr.price', 'ASC');

        if ($dimensions !== null) {
            $qb->andWhere('cr.dimensions = :dimensions')
               ->setParameter('dimensions', json_encode($dimensions));
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Find expired rates
     *
     * @return CourierRate[]
     */
    public function findExpiredRates(\DateTimeInterface $expiredBefore = null): array
    {
        $expiredBefore = $expiredBefore ?? new \DateTimeImmutable();

        return $this->createQueryBuilder('cr')
            ->andWhere('cr.validUntil < :expired_before')
            ->setParameter('expired_before', $expiredBefore)
            ->orderBy('cr.validUntil', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Clean up expired rates
     */
    public function cleanupExpiredRates(\DateTimeInterface $expiredBefore = null): int
    {
        $expiredBefore = $expiredBefore ?? new \DateTimeImmutable('-1 day');

        return $this->createQueryBuilder('cr')
            ->delete()
            ->andWhere('cr.validUntil < :expired_before')
            ->setParameter('expired_before', $expiredBefore)
            ->getQuery()
            ->execute();
    }

    /**
     * Get rate statistics for a courier
     */
    public function getRateStatistics(string $courierCode, ?\DateTimeInterface $since = null): array
    {
        $since = $since ?? new \DateTimeImmutable('-30 days');

        $qb = $this->createQueryBuilder('cr')
            ->andWhere('cr.courierCode = :courier')
            ->andWhere('cr.createdAt >= :since')
            ->setParameter('courier', $courierCode)
            ->setParameter('since', $since);

        $total = (clone $qb)
            ->select('COUNT(cr.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $avgPrice = (clone $qb)
            ->select('AVG(cr.price)')
            ->getQuery()
            ->getSingleScalarResult();

        $minPrice = (clone $qb)
            ->select('MIN(cr.price)')
            ->getQuery()
            ->getSingleScalarResult();

        $maxPrice = (clone $qb)
            ->select('MAX(cr.price)')
            ->getQuery()
            ->getSingleScalarResult();

        $available = (clone $qb)
            ->select('COUNT(cr.id)')
            ->andWhere('cr.isAvailable = :available')
            ->setParameter('available', true)
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'total_rates' => (int) $total,
            'available_rates' => (int) $available,
            'unavailable_rates' => (int) $total - (int) $available,
            'average_price' => $avgPrice ? round((float) $avgPrice, 2) : 0,
            'min_price' => $minPrice ? (float) $minPrice : 0,
            'max_price' => $maxPrice ? (float) $maxPrice : 0,
        ];
    }

    /**
     * Find rates by cache key
     */
    public function findByCacheKey(string $cacheKey): ?CourierRate
    {
        return $this->createQueryBuilder('cr')
            ->andWhere('cr.cacheKey = :cache_key')
            ->andWhere('cr.validUntil > :now')
            ->setParameter('cache_key', $cacheKey)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('cr.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Get popular routes for analytics
     */
    public function getPopularRoutes(int $limit = 20): array
    {
        return $this->createQueryBuilder('cr')
            ->select('cr.fromPostalCode', 'cr.toPostalCode', 'COUNT(cr.id) as request_count')
            ->groupBy('cr.fromPostalCode', 'cr.toPostalCode')
            ->orderBy('request_count', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Find rates with custom query builder filters
     */
    public function findWithFilters(array $filters = []): QueryBuilder
    {
        $qb = $this->createQueryBuilder('cr');

        if (isset($filters['courier_code'])) {
            $qb->andWhere('cr.courierCode = :courier_code')
               ->setParameter('courier_code', $filters['courier_code']);
        }

        if (isset($filters['service_type'])) {
            $qb->andWhere('cr.serviceType = :service_type')
               ->setParameter('service_type', $filters['service_type']);
        }

        if (isset($filters['from_postal_code'])) {
            $qb->andWhere('cr.fromPostalCode = :from_postal_code')
               ->setParameter('from_postal_code', $filters['from_postal_code']);
        }

        if (isset($filters['to_postal_code'])) {
            $qb->andWhere('cr.toPostalCode = :to_postal_code')
               ->setParameter('to_postal_code', $filters['to_postal_code']);
        }

        if (isset($filters['min_price'])) {
            $qb->andWhere('cr.price >= :min_price')
               ->setParameter('min_price', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $qb->andWhere('cr.price <= :max_price')
               ->setParameter('max_price', $filters['max_price']);
        }

        if (isset($filters['is_available'])) {
            $qb->andWhere('cr.isAvailable = :is_available')
               ->setParameter('is_available', $filters['is_available']);
        }

        if (isset($filters['valid_only']) && $filters['valid_only']) {
            $qb->andWhere('cr.validUntil > :now')
               ->setParameter('now', new \DateTimeImmutable());
        }

        return $qb;
    }
}