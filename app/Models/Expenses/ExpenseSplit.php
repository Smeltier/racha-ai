<?php

namespace App\Models\Expenses;

use DateTimeImmutable;
use App\Exceptions\ValidationException;

final class ExpenseSplit
{
    public function __construct(
        private readonly int $userId,
        private readonly Money $amountOwed,
        private ?DateTimeImmutable $settledAt = null
    ) {}

    public function settle(DateTimeImmutable $date) : void
    {
        $this->settledAt = $date;
    }

    public function getUserId() : int
    {
        return $this->userId;
    }

    public function getAmountOwed() : Money
    {
        return $this->amountOwed;
    }

    public function getSettledAt() : ?DateTimeImmutable
    {
        return $this->settledAt;
    }
}
