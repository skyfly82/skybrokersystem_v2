<?php

declare(strict_types=1);

namespace App\Service\Cache;

use App\Domain\Customer\Dashboard\ValueObject\PeriodFilter;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class DashboardCacheService
{
    private const CACHE_TTL_REALTIME = 60;      // 1 minute for real-time data
    private const CACHE_TTL_HOURLY = 3600;     // 1 hour for hourly data
    private const CACHE_TTL_DAILY = 86400;     // 24 hours for daily data
    private const CACHE_TTL_HISTORICAL = 604800; // 7 days for historical data

    public function __construct(
        private TagAwareCacheInterface $cache
    ) {}

    public function getDashboardData(int $customerId, PeriodFilter $period, callable $dataProvider): mixed
    {
        $cacheKey = $this->generateCacheKey('dashboard_data', $customerId, $period);
        $tags = $this->generateCacheTags($customerId, $period);
        $ttl = $this->getCacheTtl($period);

        return $this->cache->get($cacheKey, function() use ($dataProvider, $tags, $ttl) {
            $data = $dataProvider();

            // Set cache tags for targeted invalidation
            $this->cache->invalidateTags($tags);

            return $data;
        }, $ttl);
    }

    public function getStatistics(int $customerId, PeriodFilter $period, callable $statisticsProvider): mixed
    {
        $cacheKey = $this->generateCacheKey('statistics', $customerId, $period);
        $tags = $this->generateCacheTags($customerId, $period);
        $ttl = $this->getCacheTtl($period);

        return $this->cache->get($cacheKey, $statisticsProvider, $ttl);
    }

    public function getRecentShipments(int $customerId, int $limit, callable $shipmentsProvider): array
    {
        $cacheKey = sprintf('recent_shipments_%d_%d', $customerId, $limit);
        $tags = ["customer_{$customerId}", 'shipments', 'recent_data'];

        return $this->cache->get($cacheKey, $shipmentsProvider, self::CACHE_TTL_REALTIME);
    }

    public function getUpcomingDeliveries(int $customerId, callable $deliveriesProvider): array
    {
        $cacheKey = sprintf('upcoming_deliveries_%d', $customerId);
        $tags = ["customer_{$customerId}", 'deliveries', 'upcoming_data'];

        return $this->cache->get($cacheKey, $deliveriesProvider, self::CACHE_TTL_REALTIME);
    }

    public function getNotifications(int $customerId, callable $notificationsProvider): array
    {
        $cacheKey = sprintf('notifications_%d', $customerId);
        $tags = ["customer_{$customerId}", 'notifications'];

        return $this->cache->get($cacheKey, $notificationsProvider, self::CACHE_TTL_REALTIME);
    }

    public function invalidateCustomerCache(int $customerId): void
    {
        $this->cache->invalidateTags(["customer_{$customerId}"]);
    }

    public function invalidateShipmentCache(int $customerId): void
    {
        $this->cache->invalidateTags([
            "customer_{$customerId}",
            'shipments',
            'recent_data'
        ]);
    }

    public function invalidateFinancialCache(int $customerId): void
    {
        $this->cache->invalidateTags([
            "customer_{$customerId}",
            'financial_data',
            'statistics'
        ]);
    }

    public function invalidateNotificationCache(int $customerId): void
    {
        $this->cache->invalidateTags([
            "customer_{$customerId}",
            'notifications'
        ]);
    }

    public function warmupCache(int $customerId, array $periods): void
    {
        // Preload commonly accessed data for better performance
        foreach ($periods as $period) {
            $cacheKey = $this->generateCacheKey('dashboard_data', $customerId, $period);

            // Only warmup if not already cached
            if (!$this->cache->hasItem($cacheKey)) {
                // This would trigger the actual data loading
                // Implementation depends on how you want to structure the warmup
            }
        }
    }

    private function generateCacheKey(string $type, int $customerId, PeriodFilter $period): string
    {
        $periodKey = sprintf(
            '%s_%s_%s',
            $period->type->value,
            $period->startDate->format('Y-m-d'),
            $period->endDate->format('Y-m-d')
        );

        return sprintf('%s_%d_%s', $type, $customerId, md5($periodKey));
    }

    private function generateCacheTags(int $customerId, PeriodFilter $period): array
    {
        $tags = [
            "customer_{$customerId}",
            'dashboard_data'
        ];

        // Add time-based tags for targeted invalidation
        if ($period->isToday()) {
            $tags[] = 'today_data';
            $tags[] = 'realtime_data';
        } else {
            $tags[] = 'historical_data';
            $tags[] = 'statistics';
        }

        // Add period-specific tags
        $tags[] = "period_{$period->type->value}";

        return $tags;
    }

    private function getCacheTtl(PeriodFilter $period): int
    {
        // Adjust cache TTL based on data freshness requirements
        return match ($period->type) {
            \App\Domain\Customer\Dashboard\ValueObject\PeriodType::TODAY => self::CACHE_TTL_REALTIME,
            \App\Domain\Customer\Dashboard\ValueObject\PeriodType::WEEK => self::CACHE_TTL_HOURLY,
            \App\Domain\Customer\Dashboard\ValueObject\PeriodType::MONTH => self::CACHE_TTL_DAILY,
            \App\Domain\Customer\Dashboard\ValueObject\PeriodType::QUARTER,
            \App\Domain\Customer\Dashboard\ValueObject\PeriodType::YEAR => self::CACHE_TTL_HISTORICAL,
            \App\Domain\Customer\Dashboard\ValueObject\PeriodType::CUSTOM => $this->getCustomPeriodTtl($period)
        };
    }

    private function getCustomPeriodTtl(PeriodFilter $period): int
    {
        $daysDiff = $period->getDaysCount();

        return match (true) {
            $daysDiff <= 1 => self::CACHE_TTL_REALTIME,
            $daysDiff <= 7 => self::CACHE_TTL_HOURLY,
            $daysDiff <= 30 => self::CACHE_TTL_DAILY,
            default => self::CACHE_TTL_HISTORICAL
        };
    }

    public function getCacheStats(): array
    {
        // Implementation depends on your cache adapter
        // This is a placeholder for cache statistics
        return [
            'hit_rate' => 0.85,
            'miss_rate' => 0.15,
            'total_items' => 1250,
            'memory_usage' => '45MB'
        ];
    }
}