<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CourierPickupPoint;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * Repository for CourierPickupPoint entity
 *
 * @extends ServiceEntityRepository<CourierPickupPoint>
 */
class CourierPickupPointRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CourierPickupPoint::class);
    }

    /**
     * Save a pickup point
     */
    public function save(CourierPickupPoint $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a pickup point
     */
    public function remove(CourierPickupPoint $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find pickup point by courier and external ID
     */
    public function findByExternalId(string $courierCode, string $externalId): ?CourierPickupPoint
    {
        return $this->createQueryBuilder('cpp')
            ->andWhere('cpp.courierCode = :courier')
            ->andWhere('cpp.externalId = :external_id')
            ->setParameter('courier', $courierCode)
            ->setParameter('external_id', $externalId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find active pickup points by courier
     *
     * @return CourierPickupPoint[]
     */
    public function findActiveByCourier(string $courierCode, int $limit = null): array
    {
        $qb = $this->createQueryBuilder('cpp')
            ->andWhere('cpp.courierCode = :courier')
            ->andWhere('cpp.isActive = :active')
            ->andWhere('cpp.isAvailable = :available')
            ->setParameter('courier', $courierCode)
            ->setParameter('active', true)
            ->setParameter('available', true)
            ->orderBy('cpp.city', 'ASC')
            ->addOrderBy('cpp.name', 'ASC');

        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Find pickup points by postal code
     *
     * @return CourierPickupPoint[]
     */
    public function findByPostalCode(
        string $courierCode,
        string $postalCode,
        int $limit = 50
    ): array {
        return $this->createQueryBuilder('cpp')
            ->andWhere('cpp.courierCode = :courier')
            ->andWhere('cpp.postalCode = :postal_code')
            ->andWhere('cpp.isActive = :active')
            ->andWhere('cpp.isAvailable = :available')
            ->setParameter('courier', $courierCode)
            ->setParameter('postal_code', $postalCode)
            ->setParameter('active', true)
            ->setParameter('available', true)
            ->orderBy('cpp.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find pickup points by city
     *
     * @return CourierPickupPoint[]
     */
    public function findByCity(
        string $courierCode,
        string $city,
        int $limit = 50
    ): array {
        return $this->createQueryBuilder('cpp')
            ->andWhere('cpp.courierCode = :courier')
            ->andWhere('LOWER(cpp.city) = LOWER(:city)')
            ->andWhere('cpp.isActive = :active')
            ->andWhere('cpp.isAvailable = :available')
            ->setParameter('courier', $courierCode)
            ->setParameter('city', $city)
            ->setParameter('active', true)
            ->setParameter('available', true)
            ->orderBy('cpp.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find pickup points near coordinates (requires MySQL SPATIAL functions)
     *
     * @return CourierPickupPoint[]
     */
    public function findNearCoordinates(
        string $courierCode,
        float $latitude,
        float $longitude,
        float $radiusKm = 10.0,
        int $limit = 50
    ): array {
        // Using Haversine formula for distance calculation
        $sql = "
            SELECT pp.*, (
                6371 * acos(
                    cos(radians(:latitude))
                    * cos(radians(pp.latitude))
                    * cos(radians(pp.longitude) - radians(:longitude))
                    + sin(radians(:latitude))
                    * sin(radians(pp.latitude))
                )
            ) AS distance
            FROM v2_courier_pickup_points pp
            WHERE pp.courier_code = :courier_code
            AND pp.is_active = 1
            AND pp.is_available = 1
            AND pp.latitude IS NOT NULL
            AND pp.longitude IS NOT NULL
            HAVING distance <= :radius
            ORDER BY distance ASC
            LIMIT :limit
        ";

        $stmt = $this->getEntityManager()->getConnection()->prepare($sql);
        $result = $stmt->executeQuery([
            'courier_code' => $courierCode,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius' => $radiusKm,
            'limit' => $limit,
        ]);

        $points = [];
        $hydrator = $this->getEntityManager()->newHydrator(\Doctrine\ORM\Query::HYDRATE_OBJECT);

        foreach ($result->fetchAllAssociative() as $row) {
            $point = $this->find($row['id']);
            if ($point) {
                $point->setDistance((float) $row['distance']);
                $points[] = $point;
            }
        }

        return $points;
    }

    /**
     * Search pickup points by name or address
     *
     * @return CourierPickupPoint[]
     */
    public function searchByNameOrAddress(
        string $courierCode,
        string $query,
        int $limit = 50
    ): array {
        $query = '%' . strtolower($query) . '%';

        return $this->createQueryBuilder('cpp')
            ->andWhere('cpp.courierCode = :courier')
            ->andWhere('
                LOWER(cpp.name) LIKE :query OR
                LOWER(cpp.address) LIKE :query OR
                LOWER(cpp.city) LIKE :query
            ')
            ->andWhere('cpp.isActive = :active')
            ->andWhere('cpp.isAvailable = :available')
            ->setParameter('courier', $courierCode)
            ->setParameter('query', $query)
            ->setParameter('active', true)
            ->setParameter('available', true)
            ->orderBy('cpp.city', 'ASC')
            ->addOrderBy('cpp.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find pickup points that support specific service
     *
     * @return CourierPickupPoint[]
     */
    public function findByServiceSupport(
        string $courierCode,
        string $service,
        ?string $city = null,
        int $limit = 50
    ): array {
        $qb = $this->createQueryBuilder('cpp')
            ->andWhere('cpp.courierCode = :courier')
            ->andWhere('JSON_CONTAINS(cpp.supportedServices, :service) = 1')
            ->andWhere('cpp.isActive = :active')
            ->andWhere('cpp.isAvailable = :available')
            ->setParameter('courier', $courierCode)
            ->setParameter('service', json_encode($service))
            ->setParameter('active', true)
            ->setParameter('available', true);

        if ($city !== null) {
            $qb->andWhere('LOWER(cpp.city) = LOWER(:city)')
               ->setParameter('city', $city);
        }

        return $qb->orderBy('cpp.city', 'ASC')
            ->addOrderBy('cpp.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find pickup points by point type
     *
     * @return CourierPickupPoint[]
     */
    public function findByPointType(
        string $courierCode,
        string $pointType,
        ?string $city = null,
        int $limit = 50
    ): array {
        $qb = $this->createQueryBuilder('cpp')
            ->andWhere('cpp.courierCode = :courier')
            ->andWhere('cpp.pointType = :point_type')
            ->andWhere('cpp.isActive = :active')
            ->andWhere('cpp.isAvailable = :available')
            ->setParameter('courier', $courierCode)
            ->setParameter('point_type', $pointType)
            ->setParameter('active', true)
            ->setParameter('available', true);

        if ($city !== null) {
            $qb->andWhere('LOWER(cpp.city) = LOWER(:city)')
               ->setParameter('city', $city);
        }

        return $qb->orderBy('cpp.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Get pickup points statistics
     */
    public function getStatistics(): array
    {
        $total = $this->createQueryBuilder('cpp')
            ->select('COUNT(cpp.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $active = $this->createQueryBuilder('cpp')
            ->select('COUNT(cpp.id)')
            ->andWhere('cpp.isActive = :active')
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();

        $available = $this->createQueryBuilder('cpp')
            ->select('COUNT(cpp.id)')
            ->andWhere('cpp.isAvailable = :available')
            ->setParameter('available', true)
            ->getQuery()
            ->getSingleScalarResult();

        $withCoordinates = $this->createQueryBuilder('cpp')
            ->select('COUNT(cpp.id)')
            ->andWhere('cpp.latitude IS NOT NULL')
            ->andWhere('cpp.longitude IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'total' => (int) $total,
            'active' => (int) $active,
            'available' => (int) $available,
            'inactive' => (int) $total - (int) $active,
            'unavailable' => (int) $total - (int) $available,
            'with_coordinates' => (int) $withCoordinates,
            'without_coordinates' => (int) $total - (int) $withCoordinates,
        ];
    }

    /**
     * Get statistics by courier
     */
    public function getStatisticsByCourier(): array
    {
        $result = $this->createQueryBuilder('cpp')
            ->select('
                cpp.courierCode,
                COUNT(cpp.id) as total,
                SUM(CASE WHEN cpp.isActive = true THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN cpp.isAvailable = true THEN 1 ELSE 0 END) as available
            ')
            ->groupBy('cpp.courierCode')
            ->orderBy('cpp.courierCode', 'ASC')
            ->getQuery()
            ->getArrayResult();

        $stats = [];
        foreach ($result as $row) {
            $stats[$row['courierCode']] = [
                'total' => (int) $row['total'],
                'active' => (int) $row['active'],
                'available' => (int) $row['available'],
                'inactive' => (int) $row['total'] - (int) $row['active'],
                'unavailable' => (int) $row['total'] - (int) $row['available'],
            ];
        }

        return $stats;
    }

    /**
     * Find points that need coordinate updates
     *
     * @return CourierPickupPoint[]
     */
    public function findPointsWithoutCoordinates(int $limit = 100): array
    {
        return $this->createQueryBuilder('cpp')
            ->andWhere('cpp.latitude IS NULL OR cpp.longitude IS NULL')
            ->andWhere('cpp.isActive = :active')
            ->setParameter('active', true)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find points that haven't been synced recently
     *
     * @return CourierPickupPoint[]
     */
    public function findPointsNeedingSync(\DateTimeInterface $since, int $limit = 100): array
    {
        return $this->createQueryBuilder('cpp')
            ->andWhere('cpp.lastSyncAt IS NULL OR cpp.lastSyncAt < :since')
            ->andWhere('cpp.isActive = :active')
            ->setParameter('since', $since)
            ->setParameter('active', true)
            ->orderBy('cpp.lastSyncAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Bulk update sync timestamps
     */
    public function markAsSynced(array $pointIds): void
    {
        if (empty($pointIds)) {
            return;
        }

        $this->createQueryBuilder('cpp')
            ->update()
            ->set('cpp.lastSyncAt', ':now')
            ->set('cpp.updatedAt', ':now')
            ->where('cpp.id IN (:ids)')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('ids', $pointIds)
            ->getQuery()
            ->execute();
    }

    /**
     * Create query builder with filters
     */
    public function createQueryBuilderWithFilters(array $filters = []): QueryBuilder
    {
        $qb = $this->createQueryBuilder('cpp');

        if (isset($filters['courier_code'])) {
            $qb->andWhere('cpp.courierCode = :courier_code')
               ->setParameter('courier_code', $filters['courier_code']);
        }

        if (isset($filters['city'])) {
            $qb->andWhere('LOWER(cpp.city) = LOWER(:city)')
               ->setParameter('city', $filters['city']);
        }

        if (isset($filters['postal_code'])) {
            $qb->andWhere('cpp.postalCode = :postal_code')
               ->setParameter('postal_code', $filters['postal_code']);
        }

        if (isset($filters['point_type'])) {
            $qb->andWhere('cpp.pointType = :point_type')
               ->setParameter('point_type', $filters['point_type']);
        }

        if (isset($filters['is_active'])) {
            $qb->andWhere('cpp.isActive = :is_active')
               ->setParameter('is_active', $filters['is_active']);
        }

        if (isset($filters['is_available'])) {
            $qb->andWhere('cpp.isAvailable = :is_available')
               ->setParameter('is_available', $filters['is_available']);
        }

        if (isset($filters['search'])) {
            $search = '%' . strtolower($filters['search']) . '%';
            $qb->andWhere('
                LOWER(cpp.name) LIKE :search OR
                LOWER(cpp.address) LIKE :search OR
                LOWER(cpp.city) LIKE :search
            ')->setParameter('search', $search);
        }

        return $qb;
    }
}