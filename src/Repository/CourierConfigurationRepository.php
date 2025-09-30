<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CourierConfiguration;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * Repository for CourierConfiguration entity
 *
 * @extends ServiceEntityRepository<CourierConfiguration>
 */
class CourierConfigurationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CourierConfiguration::class);
    }

    /**
     * Save a courier configuration
     */
    public function save(CourierConfiguration $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a courier configuration
     */
    public function remove(CourierConfiguration $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find configuration by courier code and environment
     */
    public function findByCodeAndEnvironment(string $courierCode, string $environment): ?CourierConfiguration
    {
        return $this->createQueryBuilder('cc')
            ->andWhere('cc.courierCode = :code')
            ->andWhere('cc.environment = :environment')
            ->setParameter('code', $courierCode)
            ->setParameter('environment', $environment)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find active configurations for a courier
     *
     * @return CourierConfiguration[]
     */
    public function findActiveByCourierCode(string $courierCode): array
    {
        return $this->createQueryBuilder('cc')
            ->andWhere('cc.courierCode = :code')
            ->andWhere('cc.isActive = :active')
            ->setParameter('code', $courierCode)
            ->setParameter('active', true)
            ->orderBy('cc.environment', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all active configurations
     *
     * @return CourierConfiguration[]
     */
    public function findAllActive(): array
    {
        return $this->createQueryBuilder('cc')
            ->andWhere('cc.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('cc.courierCode', 'ASC')
            ->addOrderBy('cc.environment', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find production configurations
     *
     * @return CourierConfiguration[]
     */
    public function findProductionConfigurations(): array
    {
        return $this->createQueryBuilder('cc')
            ->andWhere('cc.environment = :environment')
            ->andWhere('cc.isActive = :active')
            ->setParameter('environment', 'production')
            ->setParameter('active', true)
            ->orderBy('cc.courierCode', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find sandbox configurations
     *
     * @return CourierConfiguration[]
     */
    public function findSandboxConfigurations(): array
    {
        return $this->createQueryBuilder('cc')
            ->andWhere('cc.environment = :environment')
            ->andWhere('cc.isActive = :active')
            ->setParameter('environment', 'sandbox')
            ->setParameter('active', true)
            ->orderBy('cc.courierCode', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find configurations that haven't been used recently
     *
     * @return CourierConfiguration[]
     */
    public function findUnusedSince(\DateTimeInterface $since): array
    {
        return $this->createQueryBuilder('cc')
            ->andWhere('cc.lastUsedAt IS NULL OR cc.lastUsedAt < :since')
            ->setParameter('since', $since)
            ->orderBy('cc.lastUsedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Update last used timestamp for a configuration
     */
    public function markAsUsed(int $configurationId): void
    {
        $this->createQueryBuilder('cc')
            ->update()
            ->set('cc.lastUsedAt', ':now')
            ->where('cc.id = :id')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('id', $configurationId)
            ->getQuery()
            ->execute();
    }

    /**
     * Get courier codes with active configurations
     *
     * @return string[]
     */
    public function getActiveCourierCodes(): array
    {
        $result = $this->createQueryBuilder('cc')
            ->select('DISTINCT cc.courierCode')
            ->andWhere('cc.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('cc.courierCode', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_column($result, 'courierCode');
    }

    /**
     * Find configurations with rate limiting issues
     *
     * @return CourierConfiguration[]
     */
    public function findConfigurationsWithHighRateLimit(): array
    {
        return $this->createQueryBuilder('cc')
            ->andWhere('cc.rateLimitPerHour > :limit')
            ->andWhere('cc.isActive = :active')
            ->setParameter('limit', 500)
            ->setParameter('active', true)
            ->orderBy('cc.rateLimitPerHour', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Check if courier has valid configuration for environment
     */
    public function hasValidConfiguration(string $courierCode, string $environment): bool
    {
        $count = $this->createQueryBuilder('cc')
            ->select('COUNT(cc.id)')
            ->andWhere('cc.courierCode = :code')
            ->andWhere('cc.environment = :environment')
            ->andWhere('cc.isActive = :active')
            ->setParameter('code', $courierCode)
            ->setParameter('environment', $environment)
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * Get statistics about configurations
     */
    public function getConfigurationStats(): array
    {
        $qb = $this->createQueryBuilder('cc');

        $total = (clone $qb)
            ->select('COUNT(cc.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $active = (clone $qb)
            ->select('COUNT(cc.id)')
            ->andWhere('cc.isActive = :active')
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();

        $production = (clone $qb)
            ->select('COUNT(cc.id)')
            ->andWhere('cc.environment = :environment')
            ->andWhere('cc.isActive = :active')
            ->setParameter('environment', 'production')
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();

        $sandbox = (clone $qb)
            ->select('COUNT(cc.id)')
            ->andWhere('cc.environment = :environment')
            ->andWhere('cc.isActive = :active')
            ->setParameter('environment', 'sandbox')
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'total' => (int) $total,
            'active' => (int) $active,
            'production' => (int) $production,
            'sandbox' => (int) $sandbox,
            'inactive' => (int) $total - (int) $active,
        ];
    }

    /**
     * Create query builder with common filters
     */
    public function createQueryBuilderWithFilters(array $filters = []): QueryBuilder
    {
        $qb = $this->createQueryBuilder('cc');

        if (isset($filters['courier_code'])) {
            $qb->andWhere('cc.courierCode = :courier_code')
               ->setParameter('courier_code', $filters['courier_code']);
        }

        if (isset($filters['environment'])) {
            $qb->andWhere('cc.environment = :environment')
               ->setParameter('environment', $filters['environment']);
        }

        if (isset($filters['is_active'])) {
            $qb->andWhere('cc.isActive = :is_active')
               ->setParameter('is_active', $filters['is_active']);
        }

        if (isset($filters['is_sandbox'])) {
            $qb->andWhere('cc.isSandbox = :is_sandbox')
               ->setParameter('is_sandbox', $filters['is_sandbox']);
        }

        return $qb;
    }
}