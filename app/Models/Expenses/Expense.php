<?php

namespace App\Models\Expenses;

use DateTimeImmutable;
use App\Exceptions\ValidationException;

final class Expense
{
    private function __construct(
        private ?int $id,
        private int $groupId,
        private int $payerId,
        private ?int $categoryId,
        private string $description,
        private Money $amount,
        private DateTimeImmutable $dueDate,
        private DateTimeImmutable $createdAt,
        private DateTimeImmutable $performedAt,
        private array $splits,
        private ?DateTimeImmutable $paidAt
    )
    {
        if ($this->dueDate < $this->performedAt) {
            throw new ValidationException('A data de vencimento não pode ser anterior à data de realização');
        }

        if ($this->paidAt !== null && $this->paidAt < $this->performedAt) {
            throw new ValidationException('A data de pagamento não pode ser anterior à data de realização');
        }

        $this->changeDescription($this->description);
        $this->splits = $this->validateSplits($this->splits, $this->amount);
    }

    public static function create(
        int $groupId,
        int $payerId,
        ?int $categoryId,
        string $description,
        Money $amount,
        DateTimeImmutable $dueDate,
        DateTimeImmutable $performedAt,
        array $splits,
        ?DateTimeImmutable $paidAt = null
    ) : self
    {
        return new self(
            id: null,
            groupId: $groupId,
            payerId: $payerId,
            categoryId: $categoryId,
            description: $description,
            amount: $amount,
            dueDate: $dueDate,
            createdAt: new DateTimeImmutable(),
            performedAt: $performedAt,
            splits: self::createSplits($splits),
            paidAt: $paidAt
        );
    }

    public static function createWithEqualSplits(
        int $groupId,
        int $payerId,
        ?int $categoryId,
        string $description,
        Money $amount,
        DateTimeImmutable $dueDate,
        DateTimeImmutable $performedAt,
        array $userIds,
        ?DateTimeImmutable $paidAt = null
    ) : self
    {
        if (empty($userIds)) {
            throw new ValidationException('Nenhum usuário foi informado');
        }

        if ($amount->cents() < count($userIds)) {
            throw new ValidationException('O valor não pode ser dividido entre os usuários sem gerar parcelas zeradas');
        }

        $baseAmount = intdiv($amount->cents(), count($userIds));
        $splits = [];

        foreach (array_values($userIds) as $index => $userId) {
            $extra = $index < ($amount->cents() % count($userIds)) ? 1 : 0;
            $splits[$userId] = Money::fromCents($baseAmount + $extra);
        }

        return self::create(
            $groupId,
            $payerId,
            $categoryId,
            $description,
            $amount,
            $dueDate,
            $performedAt,
            $splits,
            $paidAt
        );
    }

    public static function reconstitute(
        int $id,
        int $groupId,
        int $payerId,
        ?int $categoryId,
        string $description,
        Money $amount,
        DateTimeImmutable $dueDate,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $performedAt,
        array $splits,
        ?DateTimeImmutable $paidAt
    ) : self
    {
        return new self(
            id: $id,
            groupId: $groupId,
            payerId: $payerId,
            categoryId: $categoryId,
            description: $description,
            amount: $amount,
            dueDate: $dueDate,
            createdAt: $createdAt,
            performedAt: $performedAt,
            splits: self::indexSplits($splits),
            paidAt: $paidAt
        );
    }

    public function assignId(int $id) : void
    {
        if ($this->id !== null) {
            throw new ValidationException('A despesa já possui um identificador');
        }

        $this->id = $id;
    }

    public function assignCategory(?int $categoryId) : void
    {
        $this->categoryId = $categoryId;
    }

    public function changeDescription(string $description) : void
    {
        $description = trim($description);

        if ($description === '') {
            throw new ValidationException('A descrição não pode ser vazia');
        }

        if (mb_strlen($description) > 255) {
            throw new ValidationException('A descrição não pode ter mais de 255 caracteres');
        }

        $this->description = $description;
    }

    public function settleSplit(int $userId, DateTimeImmutable $date) : void
    {
        if (!isset($this->splits[$userId])) {
            throw new ValidationException('Usuário não participa dessa despesa');
        }

        $this->splits[$userId] = $this->splits[$userId]->withSettledAt($date);
    }

    public function getId() : ?int
    {
        return $this->id;
    }

    public function getGroupId() : int
    {
        return $this->groupId;
    }

    public function getPayerId() : int
    {
        return $this->payerId;
    }

    public function getCategoryId() : ?int
    {
        return $this->categoryId;
    }

    public function getDescription() : string
    {
        return $this->description;
    }

    public function getAmount() : Money
    {
        return $this->amount;
    }

    public function getDueDate() : DateTimeImmutable
    {
        return $this->dueDate;
    }

    public function getCreatedAt() : DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getPerformedAt() : DateTimeImmutable
    {
        return $this->performedAt;
    }

    public function getPaidAt() : ?DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function getSplits() : array
    {
        return $this->splits;
    }

    private static function createSplits(array $splits) : array
    {
        $expenseSplits = [];

        foreach ($splits as $userId => $amount) {
            $expenseSplits[$userId] = new ExpenseSplit($userId, $amount);
        }

        return $expenseSplits;
    }

    private static function validateSplits(array $splits, Money $amount) : array
    {
        if (empty($splits)) {
            throw new ValidationException('Nenhum usuário foi informado');
        }

        $totalCents = 0;

        foreach ($splits as $split) {
            $amountOwed = $split->getAmountOwed();

            if ($amountOwed->cents() <= 0) {
                throw new ValidationException('Valor inválido');
            }

            $totalCents += $amountOwed->cents();
        }

        if ($totalCents !== $amount->cents()) {
            throw new ValidationException('A soma dos valores devidos não confere com o valor total da despesa');
        }

        return $splits;
    }

    private static function indexSplits(array $splits) : array
    {
        $indexedSplits = [];

        foreach ($splits as $split) {
            if (!$split instanceof ExpenseSplit) {
                throw new ValidationException('Formato inválido para as parcelas da despesa');
            }

            $userId = $split->getUserId();

            if (isset($indexedSplits[$userId])) {
                throw new ValidationException('Usuário participa mais de uma vez dessa despesa');
            }

            $indexedSplits[$userId] = $split;
        }

        return $indexedSplits;
    }
}
