<?php

declare(strict_types=1);

namespace App\Domain\Courier\Service;

use Symfony\Contracts\Cache\CacheInterface;

/**
 * Circuit breaker pattern implementation for API fault tolerance
 * Prevents cascading failures when courier APIs are down
 */
class CircuitBreakerService
{
    private const STATE_CLOSED = 'closed';
    private const STATE_OPEN = 'open';
    private const STATE_HALF_OPEN = 'half_open';

    private const DEFAULT_FAILURE_THRESHOLD = 5;
    private const DEFAULT_TIMEOUT = 60; // seconds
    private const DEFAULT_SUCCESS_THRESHOLD = 3;

    public function __construct(
        private CacheInterface $cache,
        private int $failureThreshold = self::DEFAULT_FAILURE_THRESHOLD,
        private int $timeout = self::DEFAULT_TIMEOUT,
        private int $successThreshold = self::DEFAULT_SUCCESS_THRESHOLD
    ) {}

    /**
     * Check if request can be executed
     */
    public function canExecute(string $service): bool
    {
        $state = $this->getState($service);

        return match($state) {
            self::STATE_CLOSED => true,
            self::STATE_OPEN => $this->shouldAttemptReset($service),
            self::STATE_HALF_OPEN => $this->canAttemptInHalfOpen($service),
            default => true,
        };
    }

    /**
     * Record successful execution
     */
    public function recordSuccess(string $service): void
    {
        $state = $this->getState($service);

        if ($state === self::STATE_HALF_OPEN) {
            $successCount = $this->incrementSuccessCount($service);
            if ($successCount >= $this->successThreshold) {
                $this->reset($service);
            }
        } elseif ($state === self::STATE_CLOSED) {
            // Reset failure count on success in closed state
            $this->resetFailureCount($service);
        }
    }

    /**
     * Record failed execution
     */
    public function recordFailure(string $service): void
    {
        $state = $this->getState($service);

        if ($state === self::STATE_HALF_OPEN) {
            $this->trip($service);
        } elseif ($state === self::STATE_CLOSED) {
            $failureCount = $this->incrementFailureCount($service);
            if ($failureCount >= $this->failureThreshold) {
                $this->trip($service);
            }
        }
    }

    /**
     * Get current state of circuit breaker for service
     */
    public function getState(string $service): string
    {
        $cacheKey = $this->getStateKey($service);
        return $this->cache->get($cacheKey, fn() => self::STATE_CLOSED);
    }

    /**
     * Get circuit breaker statistics for service
     */
    public function getStats(string $service): array
    {
        return [
            'state' => $this->getState($service),
            'failure_count' => $this->getFailureCount($service),
            'success_count' => $this->getSuccessCount($service),
            'last_failure_time' => $this->getLastFailureTime($service),
            'next_attempt_time' => $this->getNextAttemptTime($service),
            'failure_threshold' => $this->failureThreshold,
            'timeout' => $this->timeout,
            'success_threshold' => $this->successThreshold,
        ];
    }

    /**
     * Manually reset circuit breaker
     */
    public function reset(string $service): void
    {
        $this->setState($service, self::STATE_CLOSED);
        $this->resetFailureCount($service);
        $this->resetSuccessCount($service);
        $this->clearLastFailureTime($service);
    }

    /**
     * Manually trip circuit breaker
     */
    public function trip(string $service): void
    {
        $this->setState($service, self::STATE_OPEN);
        $this->resetSuccessCount($service);
        $this->setLastFailureTime($service, time());
    }

    /**
     * Check if circuit should attempt reset from open to half-open
     */
    private function shouldAttemptReset(string $service): bool
    {
        $lastFailureTime = $this->getLastFailureTime($service);
        if (!$lastFailureTime) {
            return true;
        }

        $timeSinceLastFailure = time() - $lastFailureTime;
        if ($timeSinceLastFailure >= $this->timeout) {
            $this->setState($service, self::STATE_HALF_OPEN);
            return true;
        }

        return false;
    }

    /**
     * Check if request can be attempted in half-open state
     */
    private function canAttemptInHalfOpen(string $service): bool
    {
        // In half-open state, allow limited requests
        return true;
    }

    /**
     * Set circuit breaker state
     */
    private function setState(string $service, string $state): void
    {
        $cacheKey = $this->getStateKey($service);
        $cacheItem = $this->cache->getItem($cacheKey);
        $cacheItem->set($state);
        $cacheItem->expiresAfter(3600); // 1 hour TTL
        $this->cache->save($cacheItem);
    }

    /**
     * Get failure count for service
     */
    private function getFailureCount(string $service): int
    {
        $cacheKey = $this->getFailureCountKey($service);
        return $this->cache->get($cacheKey, fn() => 0);
    }

    /**
     * Increment failure count
     */
    private function incrementFailureCount(string $service): int
    {
        $cacheKey = $this->getFailureCountKey($service);
        $currentCount = $this->getFailureCount($service);
        $newCount = $currentCount + 1;

        $cacheItem = $this->cache->getItem($cacheKey);
        $cacheItem->set($newCount);
        $cacheItem->expiresAfter(3600); // 1 hour TTL
        $this->cache->save($cacheItem);

        return $newCount;
    }

    /**
     * Reset failure count
     */
    private function resetFailureCount(string $service): void
    {
        $cacheKey = $this->getFailureCountKey($service);
        $this->cache->delete($cacheKey);
    }

    /**
     * Get success count for service
     */
    private function getSuccessCount(string $service): int
    {
        $cacheKey = $this->getSuccessCountKey($service);
        return $this->cache->get($cacheKey, fn() => 0);
    }

    /**
     * Increment success count
     */
    private function incrementSuccessCount(string $service): int
    {
        $cacheKey = $this->getSuccessCountKey($service);
        $currentCount = $this->getSuccessCount($service);
        $newCount = $currentCount + 1;

        $cacheItem = $this->cache->getItem($cacheKey);
        $cacheItem->set($newCount);
        $cacheItem->expiresAfter(3600); // 1 hour TTL
        $this->cache->save($cacheItem);

        return $newCount;
    }

    /**
     * Reset success count
     */
    private function resetSuccessCount(string $service): void
    {
        $cacheKey = $this->getSuccessCountKey($service);
        $this->cache->delete($cacheKey);
    }

    /**
     * Get last failure time
     */
    private function getLastFailureTime(string $service): ?int
    {
        $cacheKey = $this->getLastFailureTimeKey($service);
        return $this->cache->get($cacheKey, fn() => null);
    }

    /**
     * Set last failure time
     */
    private function setLastFailureTime(string $service, int $timestamp): void
    {
        $cacheKey = $this->getLastFailureTimeKey($service);
        $cacheItem = $this->cache->getItem($cacheKey);
        $cacheItem->set($timestamp);
        $cacheItem->expiresAfter(3600); // 1 hour TTL
        $this->cache->save($cacheItem);
    }

    /**
     * Clear last failure time
     */
    private function clearLastFailureTime(string $service): void
    {
        $cacheKey = $this->getLastFailureTimeKey($service);
        $this->cache->delete($cacheKey);
    }

    /**
     * Get next attempt time
     */
    private function getNextAttemptTime(string $service): ?int
    {
        $lastFailureTime = $this->getLastFailureTime($service);
        return $lastFailureTime ? $lastFailureTime + $this->timeout : null;
    }

    /**
     * Generate cache keys
     */
    private function getStateKey(string $service): string
    {
        return "circuit_breaker_state_" . md5($service);
    }

    private function getFailureCountKey(string $service): string
    {
        return "circuit_breaker_failures_" . md5($service);
    }

    private function getSuccessCountKey(string $service): string
    {
        return "circuit_breaker_successes_" . md5($service);
    }

    private function getLastFailureTimeKey(string $service): string
    {
        return "circuit_breaker_last_failure_" . md5($service);
    }
}