<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Shipment;
use App\Entity\Order;
use App\Entity\Customer;
use App\Domain\Customer\Dashboard\ValueObject\PeriodFilter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ShipmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Shipment::class);
    }

    public function save(Shipment $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Shipment $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find shipment by tracking number
     */
    public function findByTrackingNumber(string $trackingNumber): ?Shipment
    {
        return $this->createQueryBuilder('s')
            ->where('s.trackingNumber = :trackingNumber')
            ->setParameter('trackingNumber', $trackingNumber)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Count all shipments for customer
     */
    public function countAllForCustomer(int $customerId): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->innerJoin('s.order', 'o')
            ->where('o.customer = :customerId')
            ->setParameter('customerId', $customerId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count active shipments for customer
     */
    public function countActiveForCustomer(int $customerId): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->innerJoin('s.order', 'o')
            ->where('o.customer = :customerId')
            ->andWhere('s.status IN (:activeStatuses)')
            ->setParameter('customerId', $customerId)
            ->setParameter('activeStatuses', ['in_transit', 'preparing', 'pickup_ready'])
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count shipments by status for customer
     */
    public function countByStatusForCustomer(int $customerId, string $status): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->innerJoin('s.order', 'o')
            ->where('o.customer = :customerId')
            ->andWhere('s.status = :status')
            ->setParameter('customerId', $customerId)
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count shipments for customer in specific month
     */
    public function countForCustomerInMonth(int $customerId, string $year, string $month): int
    {
        $startDate = new \DateTime("$year-$month-01");
        $endDate = clone $startDate;
        $endDate->modify('last day of this month')->setTime(23, 59, 59);

        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->innerJoin('s.order', 'o')
            ->where('o.customer = :customerId')
            ->andWhere('s.createdAt >= :startDate')
            ->andWhere('s.createdAt <= :endDate')
            ->setParameter('customerId', $customerId)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Find recent shipments for customer
     */
    public function findRecentForCustomer(int $customerId, int $limit = 5): array
    {
        return $this->createQueryBuilder('s')
            ->innerJoin('s.order', 'o')
            ->where('o.customer = :customerId')
            ->setParameter('customerId', $customerId)
            ->orderBy('s.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find shipments by courier service
     */
    public function findByCourierService(string $courierService, int $limit = 100): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.courierService = :courierService')
            ->setParameter('courierService', $courierService)
            ->orderBy('s.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find InPost shipments
     */
    public function findInPostShipments(int $limit = 100): array
    {
        return $this->findByCourierService('inpost', $limit);
    }

    /**
     * Find shipments by status
     */
    public function findByStatus(string $status, int $limit = 100): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.status = :status')
            ->setParameter('status', $status)
            ->orderBy('s.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find active shipments that need tracking updates
     */
    public function findActiveShipmentsForTracking(): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.status NOT IN (:finalStatuses)')
            ->andWhere('s.dispatchedAt IS NOT NULL')
            ->setParameter('finalStatuses', ['delivered', 'canceled', 'returned_to_sender', 'error'])
            ->orderBy('s.updatedAt', 'ASC')
            ->setMaxResults(50) // Limit to avoid API rate limits
            ->getQuery()
            ->getResult();
    }

    /**
     * Find shipments for customer
     */
    public function findByCustomer(Customer $customer, int $limit = 50): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.order', 'o')
            ->where('o.customer = :customer')
            ->setParameter('customer', $customer)
            ->orderBy('s.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find shipments in date range
     */
    public function findByDateRange(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get shipment statistics
     */
    public function getShipmentStats(?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->select('
                COUNT(s.id) as total_shipments,
                SUM(CASE WHEN s.status = \'created\' THEN 1 ELSE 0 END) as created_shipments,
                SUM(CASE WHEN s.status = \'dispatched\' THEN 1 ELSE 0 END) as dispatched_shipments,
                SUM(CASE WHEN s.status = \'delivered\' THEN 1 ELSE 0 END) as delivered_shipments,
                SUM(CASE WHEN s.status = \'canceled\' THEN 1 ELSE 0 END) as canceled_shipments,
                SUM(CASE WHEN s.courierService = \'inpost\' THEN 1 ELSE 0 END) as inpost_shipments,
                SUM(CASE WHEN s.courierService = \'dhl\' THEN 1 ELSE 0 END) as dhl_shipments,
                SUM(s.shippingCost) as total_shipping_cost,
                AVG(s.totalWeight) as average_weight
            ');

        if ($from && $to) {
            $qb->where('s.createdAt BETWEEN :from AND :to')
               ->setParameter('from', $from)
               ->setParameter('to', $to);
        }

        $result = $qb->getQuery()->getSingleResult();

        return [
            'total_shipments' => (int) $result['total_shipments'],
            'created_shipments' => (int) $result['created_shipments'],
            'dispatched_shipments' => (int) $result['dispatched_shipments'],
            'delivered_shipments' => (int) $result['delivered_shipments'],
            'canceled_shipments' => (int) $result['canceled_shipments'],
            'inpost_shipments' => (int) $result['inpost_shipments'],
            'dhl_shipments' => (int) $result['dhl_shipments'],
            'total_shipping_cost' => (float) ($result['total_shipping_cost'] ?? 0),
            'average_weight' => (float) ($result['average_weight'] ?? 0),
        ];
    }

    /**
     * Find shipments with COD (Cash on Delivery)
     */
    public function findShipmentsWithCOD(): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.codAmount IS NOT NULL')
            ->andWhere('s.codAmount > 0')
            ->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find overdue shipments (estimated delivery passed)
     */
    public function findOverdueShipments(): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.estimatedDeliveryAt < :now')
            ->andWhere('s.status NOT IN (:finalStatuses)')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('finalStatuses', ['delivered', 'canceled', 'returned_to_sender'])
            ->orderBy('s.estimatedDeliveryAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Search shipments by multiple criteria
     */
    public function searchShipments(array $criteria = []): array
    {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.order', 'o')
            ->leftJoin('o.customer', 'c');

        if (!empty($criteria['trackingNumber'])) {
            $qb->andWhere('s.trackingNumber LIKE :trackingNumber')
               ->setParameter('trackingNumber', '%' . $criteria['trackingNumber'] . '%');
        }

        if (!empty($criteria['recipientName'])) {
            $qb->andWhere('s.recipientName LIKE :recipientName')
               ->setParameter('recipientName', '%' . $criteria['recipientName'] . '%');
        }

        if (!empty($criteria['courierService'])) {
            $qb->andWhere('s.courierService = :courierService')
               ->setParameter('courierService', $criteria['courierService']);
        }

        if (!empty($criteria['status'])) {
            $qb->andWhere('s.status = :status')
               ->setParameter('status', $criteria['status']);
        }

        if (!empty($criteria['dateFrom'])) {
            $qb->andWhere('s.createdAt >= :dateFrom')
               ->setParameter('dateFrom', $criteria['dateFrom']);
        }

        if (!empty($criteria['dateTo'])) {
            $qb->andWhere('s.createdAt <= :dateTo')
               ->setParameter('dateTo', $criteria['dateTo']);
        }

        if (!empty($criteria['customerName'])) {
            $qb->andWhere('c.companyName LIKE :customerName')
               ->setParameter('customerName', '%' . $criteria['customerName'] . '%');
        }

        return $qb->orderBy('s.createdAt', 'DESC')
            ->setMaxResults($criteria['limit'] ?? 100)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find shipments with filters and pagination
     *
     * @return Shipment[]
     */
    public function findWithFilters(array $filters): array
    {
        $qb = $this->createQueryBuilder('s');

        if (!empty($filters['search'])) {
            $qb->andWhere($qb->expr()->orX(
                $qb->expr()->like('s.trackingNumber', ':search'),
                $qb->expr()->like('s.recipientName', ':search'),
                $qb->expr()->like('s.senderName', ':search')
            ))->setParameter('search', '%' . $filters['search'] . '%');
        }

        if (!empty($filters['status'])) {
            $qb->andWhere('s.status = :status')
               ->setParameter('status', $filters['status']);
        }

        if (!empty($filters['courier'])) {
            $qb->andWhere('s.courierService = :courier')
               ->setParameter('courier', $filters['courier']);
        }

        if (!empty($filters['date_from'])) {
            $qb->andWhere('s.createdAt >= :date_from')
               ->setParameter('date_from', new \DateTime($filters['date_from']));
        }

        if (!empty($filters['date_to'])) {
            $qb->andWhere('s.createdAt <= :date_to')
               ->setParameter('date_to', new \DateTime($filters['date_to']));
        }

        $qb->orderBy('s.createdAt', 'DESC');

        if (!empty($filters['limit'])) {
            $qb->setMaxResults($filters['limit']);
        }

        if (!empty($filters['page']) && !empty($filters['limit'])) {
            $offset = ($filters['page'] - 1) * $filters['limit'];
            $qb->setFirstResult($offset);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Count shipments with filters
     */
    public function countWithFilters(array $filters): int
    {
        $qb = $this->createQueryBuilder('s')
            ->select('COUNT(s.id)');

        if (!empty($filters['search'])) {
            $qb->andWhere($qb->expr()->orX(
                $qb->expr()->like('s.trackingNumber', ':search'),
                $qb->expr()->like('s.recipientName', ':search'),
                $qb->expr()->like('s.senderName', ':search')
            ))->setParameter('search', '%' . $filters['search'] . '%');
        }

        if (!empty($filters['status'])) {
            $qb->andWhere('s.status = :status')
               ->setParameter('status', $filters['status']);
        }

        if (!empty($filters['courier'])) {
            $qb->andWhere('s.courierService = :courier')
               ->setParameter('courier', $filters['courier']);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Count delivered shipments today
     */
    public function countDeliveredToday(): int
    {
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');

        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->andWhere('s.status = :status')
            ->andWhere('s.deliveredAt >= :today')
            ->andWhere('s.deliveredAt < :tomorrow')
            ->setParameter('status', 'delivered')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count delivered shipments in range
     */
    public function countDeliveredInRange(\DateTimeInterface $from, \DateTimeInterface $to): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->andWhere('s.status = :status')
            ->andWhere('s.deliveredAt >= :from')
            ->andWhere('s.deliveredAt < :to')
            ->setParameter('status', 'delivered')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count created shipments in range
     */
    public function countCreatedInRange(\DateTimeInterface $from, \DateTimeInterface $to): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->andWhere('s.createdAt >= :from')
            ->andWhere('s.createdAt < :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Get shipments that need status synchronization from courier
     */
    public function findShipmentsForStatusSync(string $courierService, int $hoursOld = 1): array
    {
        $cutoffTime = new \DateTimeImmutable("-{$hoursOld} hours");

        return $this->createQueryBuilder('s')
            ->where('s.courierService = :courierService')
            ->andWhere('s.status NOT IN (:finalStatuses)')
            ->andWhere('s.updatedAt < :cutoffTime OR s.updatedAt IS NULL')
            ->setParameter('courierService', $courierService)
            ->setParameter('finalStatuses', ['delivered', 'canceled', 'returned_to_sender', 'error'])
            ->setParameter('cutoffTime', $cutoffTime)
            ->orderBy('s.updatedAt', 'ASC NULLS FIRST')
            ->setMaxResults(20) // Limit to respect API rate limits
            ->getQuery()
            ->getResult();
    }

    /**
     * Find shipments by customer and period for dashboard
     */
    public function findByCustomerAndPeriod(int $customerId, PeriodFilter $period): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.order', 'o')
            ->where('o.customer = :customerId')
            ->andWhere('s.createdAt >= :startDate')
            ->andWhere('s.createdAt <= :endDate')
            ->setParameter('customerId', $customerId)
            ->setParameter('startDate', $period->startDate)
            ->setParameter('endDate', $period->endDate)
            ->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find recent shipments by customer
     */
    public function findRecentByCustomer(int $customerId, int $limit = 10): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.order', 'o')
            ->where('o.customer = :customerId')
            ->setParameter('customerId', $customerId)
            ->orderBy('s.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find upcoming deliveries for customer
     */
    public function findUpcomingDeliveries(int $customerId): array
    {
        $now = new \DateTimeImmutable();
        $nextWeek = $now->modify('+7 days');

        return $this->createQueryBuilder('s')
            ->join('s.order', 'o')
            ->where('o.customer = :customerId')
            ->andWhere('s.estimatedDeliveryAt IS NOT NULL')
            ->andWhere('s.estimatedDeliveryAt BETWEEN :now AND :nextWeek')
            ->andWhere('s.status NOT IN (:completedStatuses)')
            ->setParameter('customerId', $customerId)
            ->setParameter('now', $now)
            ->setParameter('nextWeek', $nextWeek)
            ->setParameter('completedStatuses', ['delivered', 'canceled'])
            ->orderBy('s.estimatedDeliveryAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get customer shipment statistics for period
     */
    public function getCustomerStatistics(int $customerId, PeriodFilter $period): array
    {
        $qb = $this->createQueryBuilder('s')
            ->select('
                COUNT(s.id) as total_shipments,
                SUM(CASE WHEN s.status = \'delivered\' THEN 1 ELSE 0 END) as completed_shipments,
                SUM(CASE WHEN s.status IN (\'created\', \'confirmed\') THEN 1 ELSE 0 END) as pending_shipments,
                SUM(CASE WHEN s.status IN (\'dispatched\', \'in_transit\') THEN 1 ELSE 0 END) as in_transit_shipments,
                SUM(CASE WHEN s.status = \'canceled\' THEN 1 ELSE 0 END) as canceled_shipments,
                AVG(CASE WHEN s.status = \'delivered\' AND s.deliveredAt IS NOT NULL AND s.createdAt IS NOT NULL
                    THEN DATEDIFF(s.deliveredAt, s.createdAt) ELSE NULL END) as avg_delivery_days,
                SUM(COALESCE(s.shippingCost, 0)) as total_shipping_cost
            ')
            ->join('s.order', 'o')
            ->where('o.customer = :customerId')
            ->andWhere('s.createdAt >= :startDate')
            ->andWhere('s.createdAt <= :endDate')
            ->setParameter('customerId', $customerId)
            ->setParameter('startDate', $period->startDate)
            ->setParameter('endDate', $period->endDate);

        return $qb->getQuery()->getSingleResult();
    }

    /**
     * Get daily shipment counts for customer
     */
    public function getDailyShipmentCounts(int $customerId, PeriodFilter $period): array
    {
        $qb = $this->createQueryBuilder('s')
            ->select('DATE(s.createdAt) as date, COUNT(s.id) as count')
            ->join('s.order', 'o')
            ->where('o.customer = :customerId')
            ->andWhere('s.createdAt >= :startDate')
            ->andWhere('s.createdAt <= :endDate')
            ->setParameter('customerId', $customerId)
            ->setParameter('startDate', $period->startDate)
            ->setParameter('endDate', $period->endDate)
            ->groupBy('DATE(s.createdAt)')
            ->orderBy('date', 'ASC');

        $results = $qb->getQuery()->getResult();
        $dailyCounts = [];

        foreach ($results as $result) {
            $dailyCounts[$result['date']] = (int) $result['count'];
        }

        return $dailyCounts;
    }

    /**
     * Get courier service breakdown for customer
     */
    public function getCourierBreakdown(int $customerId, PeriodFilter $period): array
    {
        $qb = $this->createQueryBuilder('s')
            ->select('s.courierService as courier, COUNT(s.id) as count')
            ->join('s.order', 'o')
            ->where('o.customer = :customerId')
            ->andWhere('s.createdAt >= :startDate')
            ->andWhere('s.createdAt <= :endDate')
            ->setParameter('customerId', $customerId)
            ->setParameter('startDate', $period->startDate)
            ->setParameter('endDate', $period->endDate)
            ->groupBy('s.courierService')
            ->orderBy('count', 'DESC');

        $results = $qb->getQuery()->getResult();
        $breakdown = [];

        foreach ($results as $result) {
            $breakdown[$result['courier']] = (int) $result['count'];
        }

        return $breakdown;
    }
}
