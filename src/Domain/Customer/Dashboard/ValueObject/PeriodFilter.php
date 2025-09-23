<?php

declare(strict_types=1);

namespace App\Domain\Customer\Dashboard\ValueObject;

enum PeriodType: string
{
    case TODAY = 'today';
    case WEEK = 'week';
    case MONTH = 'month';
    case QUARTER = 'quarter';
    case YEAR = 'year';
    case CUSTOM = 'custom';
}

final readonly class PeriodFilter
{
    public function __construct(
        public PeriodType $type,
        public \DateTimeImmutable $startDate,
        public \DateTimeImmutable $endDate
    ) {}

    public static function today(): self
    {
        $now = new \DateTimeImmutable();
        return new self(
            PeriodType::TODAY,
            $now->setTime(0, 0, 0),
            $now->setTime(23, 59, 59)
        );
    }

    public static function thisWeek(): self
    {
        $now = new \DateTimeImmutable();
        $startOfWeek = $now->modify('monday this week')->setTime(0, 0, 0);
        $endOfWeek = $now->modify('sunday this week')->setTime(23, 59, 59);

        return new self(PeriodType::WEEK, $startOfWeek, $endOfWeek);
    }

    public static function thisMonth(): self
    {
        $now = new \DateTimeImmutable();
        $startOfMonth = $now->modify('first day of this month')->setTime(0, 0, 0);
        $endOfMonth = $now->modify('last day of this month')->setTime(23, 59, 59);

        return new self(PeriodType::MONTH, $startOfMonth, $endOfMonth);
    }

    public static function thisQuarter(): self
    {
        $now = new \DateTimeImmutable();
        $quarter = (int) ceil($now->format('n') / 3);
        $startMonth = ($quarter - 1) * 3 + 1;

        $startOfQuarter = $now->setDate((int) $now->format('Y'), $startMonth, 1)->setTime(0, 0, 0);
        $endOfQuarter = $startOfQuarter->modify('+2 months')->modify('last day of this month')->setTime(23, 59, 59);

        return new self(PeriodType::QUARTER, $startOfQuarter, $endOfQuarter);
    }

    public static function thisYear(): self
    {
        $now = new \DateTimeImmutable();
        $startOfYear = $now->setDate((int) $now->format('Y'), 1, 1)->setTime(0, 0, 0);
        $endOfYear = $now->setDate((int) $now->format('Y'), 12, 31)->setTime(23, 59, 59);

        return new self(PeriodType::YEAR, $startOfYear, $endOfYear);
    }

    public static function custom(\DateTimeImmutable $start, \DateTimeImmutable $end): self
    {
        return new self(
            PeriodType::CUSTOM,
            $start->setTime(0, 0, 0),
            $end->setTime(23, 59, 59)
        );
    }

    public function getDaysCount(): int
    {
        return $this->startDate->diff($this->endDate)->days + 1;
    }

    public function isToday(): bool
    {
        return $this->type === PeriodType::TODAY;
    }

    public function contains(\DateTimeInterface $date): bool
    {
        return $date >= $this->startDate && $date <= $this->endDate;
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'start_date' => $this->startDate->format('Y-m-d H:i:s'),
            'end_date' => $this->endDate->format('Y-m-d H:i:s'),
            'days_count' => $this->getDaysCount()
        ];
    }
}