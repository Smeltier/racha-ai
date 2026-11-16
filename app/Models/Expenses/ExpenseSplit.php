<?php

namespace App\Models\Expenses;

use DateTimeImmutable;
use App\Exceptions\ValidationException;

final class ExpenseSplit
{
    public function __construct(
        public readonly int $userId,
        public readonly Money $amountOwed,
        private ?DateTimeImmutable $settledAt = null
    ) {}

    public static function splitEqually(Money $amount, array $userIds) : array
    {
        if ($userIds === []) {
            throw new ValidationException('A lista de usuários não pode estar vazia');
        }

        if (count($userIds) !== count(array_unique($userIds))) {
            throw new ValidationException('A lista de usuários não pode conter IDs duplicados');
        }

        if ($amount->cents() % count($userIds) !== 0) {
            throw new ValidationException('O valor total não pode ser dividido igualmente entre os usuários');
        }

        $baseAmount = intdiv($amount->cents(), count($userIds));
        $remainder = $amount->cents() % count($userIds);
        $splits = [];

        foreach(array_values($userIds) as $index => $userId) {
            if ($userId <= 0) {
                throw new ValidationException('Usuário inválido');
            }

            $cents = $baseAmount + ($index < $remainder ? 1 : 0);

            $splits[] = new self(
                $userId,
                Money::fromCents($cents)
            );
        }

        return $splits;
    }

    public function settle(DateTimeImmutable $date) : void
    {
        $this->settledAt = $date;
    }

    public function getSettledAt() : ?DateTimeImmutable
    {
        return $this->settledAt;
    }
}
