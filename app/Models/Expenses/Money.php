<?php

namespace App\Models\Expenses;

use App\Exceptions\MoneyAmountException;

final class Money
{
    private int $cents;

    private function __construct(int $cents)
    {
        if ($cents <= 0) {
            throw new MoneyAmountException('O valor em centavos deve ser maior que zero.');
        }

        $this->cents = $cents;
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public function cents(): int
    {
        return $this->cents;
    }
}
