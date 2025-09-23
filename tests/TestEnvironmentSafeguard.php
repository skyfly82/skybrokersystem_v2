<?php

declare(strict_types=1);

namespace App\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Test Environment Safeguard
 *
 * ⚠️ CRITICAL SAFETY CHECK ⚠️
 * This class ensures ALL tests run ONLY in TEST environment
 * and NEVER against production MEEST API
 */
class TestEnvironmentSafeguard extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->enforceTestEnvironment();
    }

    /**
     * Enforce that we're in test environment
     */
    private function enforceTestEnvironment(): void
    {
        // Check environment variables
        $environment = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? 'prod';
        $meestBaseUrl = $_ENV['MEEST_API_BASE_URL'] ?? 'https://mwl.meest.com/mwl';
        $testMode = $_ENV['TEST_MODE'] ?? 'false';

        // CRITICAL SAFETY CHECKS
        if ($environment !== 'test') {
            throw new \RuntimeException(
                "⚠️ SAFETY VIOLATION: Tests can only run in TEST environment! " .
                "Current: {$environment}. Set APP_ENV=test"
            );
        }

        if (str_contains($meestBaseUrl, 'mwl.meest.com')) {
            throw new \RuntimeException(
                "⚠️ SAFETY VIOLATION: Production MEEST URL detected! " .
                "URL: {$meestBaseUrl}. Must use https://mwl-stage.meest.com/mwl"
            );
        }

        if (!str_contains($meestBaseUrl, 'stage') && !str_contains($meestBaseUrl, 'test')) {
            throw new \RuntimeException(
                "⚠️ SAFETY VIOLATION: Non-test MEEST URL detected! " .
                "URL: {$meestBaseUrl}. Must contain 'stage' or 'test'"
            );
        }

        if ($testMode !== 'true') {
            throw new \RuntimeException(
                "⚠️ SAFETY VIOLATION: TEST_MODE must be 'true'! " .
                "Current: {$testMode}"
            );
        }

        // Log safety confirmation
        echo "\n✅ SAFETY CHECK PASSED: Running in TEST environment only\n";
        echo "   - Environment: {$environment}\n";
        echo "   - MEEST URL: {$meestBaseUrl}\n";
        echo "   - Test Mode: {$testMode}\n\n";
    }

    /**
     * Basic test to verify safeguard works
     */
    public function testEnvironmentSafeguard(): void
    {
        $this->assertTrue(true, 'Environment safeguard passed');
    }

    /**
     * Verify test credentials are used
     */
    public function testMeestTestCredentials(): void
    {
        $username = $_ENV['MEEST_API_USERNAME'] ?? '';
        $password = $_ENV['MEEST_API_PASSWORD'] ?? '';

        $this->assertEquals('BLPAMST', $username, 'Must use TEST username');
        $this->assertEquals('h+gl3P3(Wl', $password, 'Must use TEST password');
    }

    /**
     * Verify staging URL is used
     */
    public function testMeestStagingUrl(): void
    {
        $baseUrl = $_ENV['MEEST_API_BASE_URL'] ?? '';

        $this->assertStringContains(
            'mwl-stage.meest.com',
            $baseUrl,
            'Must use STAGING URL only'
        );
    }
}