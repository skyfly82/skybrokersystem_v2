<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Customer\Dashboard\Entity\DashboardStatistics;
use App\Domain\Customer\Dashboard\ValueObject\PeriodFilter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DashboardStatistics>
 */
class DashboardStatisticsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DashboardStatistics::class);
    }

    public function save(DashboardStatistics $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(DashboardStatistics $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find cached statistics for customer and period
     */
    public function findByCustomerAndPeriod(int $customerId, PeriodFilter $period): ?DashboardStatistics
    {
        return $this->createQueryBuilder('ds')
            ->where('ds.customerId = :customerId')
            ->andWhere('ds.periodStart = :periodStart')
            ->andWhere('ds.periodEnd = :periodEnd')
            ->setParameter('customerId', $customerId)
            ->setParameter('periodStart', $period->startDate)
            ->setParameter('periodEnd', $period->endDate)
            ->orderBy('ds.calculatedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find statistics that need recalculation (older than specified hours)
     */
    public function findStaleStatistics(int $hoursOld = 24): array
    {
        $cutoffTime = new \DateTimeImmutable("-{$hoursOld} hours");

        return $this->createQueryBuilder('ds')
            ->where('ds.calculatedAt < :cutoffTime')
            ->setParameter('cutoffTime', $cutoffTime)
            ->orderBy('ds.calculatedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Remove old statistics to keep the table clean
     */
    public function removeOldStatistics(int $daysOld = 30): int
    {
        $cutoffDate = new \DateTimeImmutable("-{$daysOld} days");

        return $this->createQueryBuilder('ds')
            ->delete()
            ->where('ds.createdAt < :cutoffDate')
            ->setParameter('cutoffDate', $cutoffDate)
            ->getQuery()
            ->execute();
    }

    /**
     * Find latest statistics for each customer
     */
    public function findLatestByCustomers(array $customerIds): array
    {
        $qb = $this->createQueryBuilder('ds')
            ->where('ds.customerId IN (:customerIds)')
            ->setParameter('customerIds', $customerIds)
            ->orderBy('ds.customerId', 'ASC')
            ->addOrderBy('ds.calculatedAt', 'DESC');

        $results = $qb->getQuery()->getResult();
        $latest = [];

        foreach ($results as $stat) {
            $customerId = $stat->getCustomerId();
            if (!isset($latest[$customerId])) {
                $latest[$customerId] = $stat;
            }
        }

        return $latest;
    }

    /**
     * Get statistics summary for admin dashboard
     */
    public function getGlobalSummary(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $qb = $this->createQueryBuilder('ds')
            ->select([
                'COUNT(DISTINCT ds.customerId) as active_customers',
                'SUM(ds.totalShipments) as total_shipments',
                'SUM(ds.completedShipments) as completed_shipments',
                'AVG(ds.successRate) as avg_success_rate',
                'SUM(CAST(ds.totalValue as DECIMAL(10,2))) as total_value',
                'AVG(ds.avgDeliveryTime) as avg_delivery_time'
            ])
            ->where('ds.periodStart >= :from')
            ->andWhere('ds.periodEnd <= :to')
            ->andWhere('ds.calculatedAt = (
                SELECT MAX(ds2.calculatedAt)
                FROM App\Domain\Customer\Dashboard\Entity\DashboardStatistics ds2
                WHERE ds2.customerId = ds.customerId
                AND ds2.periodStart = ds.periodStart
                AND ds2.periodEnd = ds.periodEnd
            )')
            ->setParameter('from', $from)
            ->setParameter('to', $to);

        return $qb->getQuery()->getSingleResult();
    }

    /**
     * Find customers with declining performance
     */
    public function findCustomersWithDecliningPerformance(float $thresholdPercentage = -10.0): array
    {
        $thisMonth = new \DateTimeImmutable('first day of this month');
        $lastMonth = new \DateTimeImmutable('first day of last month');
        $endLastMonth = new \DateTimeImmutable('last day of last month');

        // This is a simplified version - in real implementation you'd compare periods
        return $this->createQueryBuilder('ds')
            ->where('ds.periodStart >= :thisMonth')
            ->andWhere('ds.successRate < :threshold')
            ->setParameter('thisMonth', $thisMonth)
            ->setParameter('threshold', 80.0) // 80% success rate threshold
            ->orderBy('ds.successRate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get courier performance comparison across customers
     */
    public function getCourierPerformanceComparison(PeriodFilter $period): array
    {
        $qb = $this->createQueryBuilder('ds')
            ->where('ds.periodStart >= :periodStart')
            ->andWhere('ds.periodEnd <= :periodEnd')
            ->setParameter('periodStart', $period->startDate)
            ->setParameter('periodEnd', $period->endDate)
            ->orderBy('ds.calculatedAt', 'DESC');

        $results = $qb->getQuery()->getResult();
        $courierStats = [];

        foreach ($results as $stat) {
            $breakdown = $stat->getCourierBreakdown();
            foreach ($breakdown as $courier => $count) {
                if (!isset($courierStats[$courier])) {
                    $courierStats[$courier] = [
                        'total_shipments' => 0,
                        'customers_using' => 0,
                        'avg_success_rate' => 0.0
                    ];
                }

                $courierStats[$courier]['total_shipments'] += $count;
                $courierStats[$courier]['customers_using']++;
            }
        }

        return $courierStats;
    }

    /**
     * Find statistics needing cache refresh based on activity
     */
    public function findStatisticsForRefresh(int $customerId, int $minutesOld = 30): array
    {
        $cutoffTime = new \DateTimeImmutable("-{$minutesOld} minutes");

        return $this->createQueryBuilder('ds')
            ->where('ds.customerId = :customerId')
            ->andWhere('ds.calculatedAt < :cutoffTime')
            ->setParameter('customerId', $customerId)
            ->setParameter('cutoffTime', $cutoffTime)
            ->orderBy('ds.calculatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count statistics entries for customer (for monitoring storage usage)
     */
    public function countByCustomer(int $customerId): int
    {
        return (int) $this->createQueryBuilder('ds')
            ->select('COUNT(ds.id)')
            ->where('ds.customerId = :customerId')
            ->setParameter('customerId', $customerId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Find customers with no recent statistics (potential issues)
     */
    public function findCustomersWithoutRecentStatistics(int $daysOld = 7): array
    {
        $cutoffDate = new \DateTimeImmutable("-{$daysOld} days");

        $subQuery = $this->getEntityManager()->createQueryBuilder()
            ->select('DISTINCT ds2.customerId')
            ->from(DashboardStatistics::class, 'ds2')
            ->where('ds2.calculatedAt >= :cutoffDate')
            ->getDQL();

        return $this->createQueryBuilder('ds')
            ->select('DISTINCT ds.customerId')
            ->where('ds.customerId NOT IN (' . $subQuery . ')')
            ->setParameter('cutoffDate', $cutoffDate)
            ->getQuery()
            ->getSingleColumnResult();
    }
}