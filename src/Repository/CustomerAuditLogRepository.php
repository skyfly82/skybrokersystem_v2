<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Customer;
use App\Entity\CustomerAuditLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<CustomerAuditLog>
 *
 * @method CustomerAuditLog|null find($id, $lockMode = null, $lockVersion = null)
 * @method CustomerAuditLog|null findOneBy(array $criteria, array $orderBy = null)
 * @method CustomerAuditLog[]    findAll()
 * @method CustomerAuditLog[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CustomerAuditLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CustomerAuditLog::class);
    }

    /**
     * Find audit logs for customer with pagination
     */
    public function findByCustomerPaginated(
        Customer $customer,
        int $page = 1,
        int $limit = 50,
        ?string $eventType = null,
        ?\DateTimeInterface $fromDate = null,
        ?\DateTimeInterface $toDate = null
    ): array {
        $qb = $this->createQueryBuilder('a')
            ->where('a.customer = :customer')
            ->setParameter('customer', $customer)
            ->orderBy('a.createdAt', 'DESC');

        if ($eventType) {
            $qb->andWhere('a.eventType = :eventType')
               ->setParameter('eventType', $eventType);
        }

        if ($fromDate) {
            $qb->andWhere('a.createdAt >= :fromDate')
               ->setParameter('fromDate', $fromDate);
        }

        if ($toDate) {
            $qb->andWhere('a.createdAt <= :toDate')
               ->setParameter('toDate', $toDate);
        }

        $totalQuery = clone $qb;
        $total = count($totalQuery->getQuery()->getResult());

        $offset = ($page - 1) * $limit;
        $results = $qb
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [
            'items' => $results,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit),
        ];
    }

    /**
     * Get audit statistics for customer
     */
    public function getAuditStatistics(Customer $customer, ?\DateTimeInterface $fromDate = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->select('a.eventType, a.status, COUNT(a.id) as count')
            ->where('a.customer = :customer')
            ->setParameter('customer', $customer)
            ->groupBy('a.eventType, a.status');

        if ($fromDate) {
            $qb->andWhere('a.createdAt >= :fromDate')
               ->setParameter('fromDate', $fromDate);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Get recent login attempts
     */
    public function getRecentLoginAttempts(Customer $customer, int $limit = 10): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.customer = :customer')
            ->andWhere('a.eventType IN (:types)')
            ->setParameter('customer', $customer)
            ->setParameter('types', ['login_success', 'login_failed'])
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Get failed login attempts in time period
     */
    public function getFailedLoginAttempts(
        Customer $customer,
        \DateTimeInterface $since
    ): array {
        return $this->createQueryBuilder('a')
            ->where('a.customer = :customer')
            ->andWhere('a.eventType = :eventType')
            ->andWhere('a.createdAt >= :since')
            ->setParameter('customer', $customer)
            ->setParameter('eventType', 'login_failed')
            ->setParameter('since', $since)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get available event types for customer
     */
    public function getAvailableEventTypes(Customer $customer): array
    {
        $results = $this->createQueryBuilder('a')
            ->select('DISTINCT a.eventType')
            ->where('a.customer = :customer')
            ->setParameter('customer', $customer)
            ->orderBy('a.eventType', 'ASC')
            ->getQuery()
            ->getResult();

        return array_column($results, 'eventType');
    }

    /**
     * Clean old audit logs (for data retention)
     */
    public function cleanOldLogs(\DateTimeInterface $beforeDate): int
    {
        return $this->createQueryBuilder('a')
            ->delete()
            ->where('a.createdAt < :beforeDate')
            ->setParameter('beforeDate', $beforeDate)
            ->getQuery()
            ->execute();
    }

    /**
     * Export audit logs to array
     */
    public function exportAuditLogs(
        Customer $customer,
        ?\DateTimeInterface $fromDate = null,
        ?\DateTimeInterface $toDate = null
    ): array {
        $qb = $this->createQueryBuilder('a')
            ->where('a.customer = :customer')
            ->setParameter('customer', $customer)
            ->orderBy('a.createdAt', 'DESC');

        if ($fromDate) {
            $qb->andWhere('a.createdAt >= :fromDate')
               ->setParameter('fromDate', $fromDate);
        }

        if ($toDate) {
            $qb->andWhere('a.createdAt <= :toDate')
               ->setParameter('toDate', $toDate);
        }

        $logs = $qb->getQuery()->getResult();
        $export = [];

        /** @var CustomerAuditLog $log */
        foreach ($logs as $log) {
            $export[] = [
                'id' => $log->getId(),
                'event_type' => $log->getEventType(),
                'event_description' => $log->getEventDescription(),
                'status' => $log->getStatus(),
                'ip_address' => $log->getIpAddress(),
                'user_agent' => $log->getUserAgent(),
                'created_at' => $log->getCreatedAt()?->format('Y-m-d H:i:s'),
                'event_data' => $log->getEventData(),
                'old_data' => $log->getOldData(),
                'new_data' => $log->getNewData(),
            ];
        }

        return $export;
    }
}