<?php

declare(strict_types=1);

namespace App\Command;

use App\Domain\Customer\Dashboard\Service\DashboardDataProvider;
use App\Domain\Customer\Dashboard\ValueObject\PeriodFilter;
use App\Repository\CustomerRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Psr\Log\LoggerInterface;

#[AsCommand(
    name: 'dashboard:cache:warmup',
    description: 'Warmup dashboard cache for all active customers'
)]
class DashboardCacheWarmupCommand extends Command
{
    public function __construct(
        private DashboardDataProvider $dashboardDataProvider,
        private CustomerRepository $customerRepository,
        private LoggerInterface $logger
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Warmup dashboard cache for all active customers')
            ->addOption('customer-id', 'c', InputOption::VALUE_OPTIONAL, 'Specific customer ID to warmup')
            ->addOption('periods', 'p', InputOption::VALUE_IS_ARRAY | InputOption::VALUE_OPTIONAL,
                'Periods to warmup (today,week,month,quarter,year)', ['today', 'week', 'month'])
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would be done without executing')
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Force cache regeneration even if exists')
            ->setHelp(
                'This command preloads dashboard data into cache for better performance.' . PHP_EOL .
                'It processes all active customers and their most commonly used time periods.' . PHP_EOL . PHP_EOL .
                'Examples:' . PHP_EOL .
                '  php bin/console dashboard:cache:warmup' . PHP_EOL .
                '  php bin/console dashboard:cache:warmup --customer-id=123' . PHP_EOL .
                '  php bin/console dashboard:cache:warmup --periods=today --periods=month' . PHP_EOL .
                '  php bin/console dashboard:cache:warmup --dry-run'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $startTime = microtime(true);

        $customerId = $input->getOption('customer-id');
        $periods = $input->getOption('periods');
        $dryRun = $input->getOption('dry-run');
        $force = $input->getOption('force');

        if ($dryRun) {
            $io->note('DRY RUN MODE - No actual cache warming will be performed');
        }

        $io->title('Dashboard Cache Warmup');

        try {
            // Get customers to process
            $customers = $this->getCustomersToProcess($customerId);

            if (empty($customers)) {
                $io->warning('No active customers found to process');
                return Command::SUCCESS;
            }

            $totalCustomers = count($customers);
            $totalPeriods = count($periods);
            $totalOperations = $totalCustomers * $totalPeriods;

            $io->section("Processing {$totalCustomers} customers with {$totalPeriods} periods each ({$totalOperations} operations)");

            $progressBar = $io->createProgressBar($totalOperations);
            $progressBar->setFormat('debug');

            $successCount = 0;
            $errorCount = 0;
            $cacheHits = 0;

            foreach ($customers as $customer) {
                foreach ($periods as $periodName) {
                    $progressBar->advance();

                    try {
                        $period = $this->createPeriodFilter($periodName);

                        if (!$dryRun) {
                            $startTimeOperation = microtime(true);

                            // Check if cache already exists (unless force is used)
                            if (!$force) {
                                // This would require implementing cache existence check
                                // For now, we'll always generate
                            }

                            $dashboardData = $this->dashboardDataProvider->getDashboardData(
                                $customer->getId(),
                                $period
                            );

                            $operationTime = round((microtime(true) - $startTimeOperation) * 1000, 2);

                            $this->logger->info('Dashboard cache warmed', [
                                'customer_id' => $customer->getId(),
                                'period' => $periodName,
                                'generation_time_ms' => $operationTime,
                                'shipments_count' => $dashboardData->shipmentStats->totalShipments
                            ]);

                            $successCount++;
                        } else {
                            $io->writeln(sprintf(
                                '  Would warmup cache for customer %d, period %s',
                                $customer->getId(),
                                $periodName
                            ), OutputInterface::VERBOSITY_VERBOSE);
                            $successCount++;
                        }

                    } catch (\Exception $e) {
                        $errorCount++;

                        $this->logger->error('Dashboard cache warmup failed', [
                            'customer_id' => $customer->getId(),
                            'period' => $periodName,
                            'error' => $e->getMessage()
                        ]);

                        if ($io->isVerbose()) {
                            $io->writeln(sprintf(
                                '  <error>Error for customer %d, period %s: %s</error>',
                                $customer->getId(),
                                $periodName,
                                $e->getMessage()
                            ));
                        }
                    }
                }
            }

            $progressBar->finish();
            $io->newLine(2);

            $totalTime = round(microtime(true) - $startTime, 2);

            // Results summary
            $io->section('Warmup Results');

            $io->table([
                'Metric', 'Value'
            ], [
                ['Total Customers', $totalCustomers],
                ['Total Periods', $totalPeriods],
                ['Total Operations', $totalOperations],
                ['Successful Operations', $successCount],
                ['Failed Operations', $errorCount],
                ['Cache Hits', $cacheHits],
                ['Success Rate', round(($successCount / $totalOperations) * 100, 2) . '%'],
                ['Total Time', $totalTime . 's'],
                ['Avg Time per Operation', round($totalTime / $totalOperations, 3) . 's'],
            ]);

            if ($errorCount > 0) {
                $io->warning(sprintf('%d operations failed. Check logs for details.', $errorCount));
            }

            if (!$dryRun) {
                $io->success(sprintf(
                    'Cache warmup completed! %d/%d operations successful in %s seconds.',
                    $successCount,
                    $totalOperations,
                    $totalTime
                ));
            } else {
                $io->info('Dry run completed. Use without --dry-run to actually warm the cache.');
            }

            return $errorCount > 0 ? Command::FAILURE : Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error(sprintf('Cache warmup failed: %s', $e->getMessage()));
            $this->logger->error('Dashboard cache warmup command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return Command::FAILURE;
        }
    }

    private function getCustomersToProcess(?int $customerId): array
    {
        if ($customerId) {
            $customer = $this->customerRepository->find($customerId);
            return $customer && $customer->getStatus() === 'active' ? [$customer] : [];
        }

        return $this->customerRepository->findBy(['status' => 'active']);
    }

    private function createPeriodFilter(string $periodName): PeriodFilter
    {
        return match ($periodName) {
            'today' => PeriodFilter::today(),
            'week' => PeriodFilter::thisWeek(),
            'month' => PeriodFilter::thisMonth(),
            'quarter' => PeriodFilter::thisQuarter(),
            'year' => PeriodFilter::thisYear(),
            default => throw new \InvalidArgumentException("Unknown period: {$periodName}")
        };
    }
}