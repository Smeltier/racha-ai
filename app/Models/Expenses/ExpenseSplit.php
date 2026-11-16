<?php

namespace App\Models\Expenses;

use DateTimeImmutable;

final class ExpenseSplit
{
    public function __construct(
        public readonly int $userId,
        public readonly Money $amountOwed,
        private ?DateTimeImmutable $settledAt = null
    ) {}

    public function settle(DateTimeImmutable $date) : void
    {
        $this->settledAt = $date;
    }

    public function getSettledAt() : ?DateTimeImmutable
    {
        return $this->settledAt;
    }
}
