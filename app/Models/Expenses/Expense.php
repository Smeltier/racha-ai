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
    }

    public static function create(
        int $groupId,
        int $payerId,
        ?int $categoryId,
        string $description,
        Money $amount,
        DateTimeImmutable $dueDate,
        DateTimeImmutable $performedAt,
        ?DateTimeImmutable $paidAt = null
    ) : self
    {
        return new self(
            null,
            $groupId,
            $payerId,
            $categoryId,
            $description,
            $amount,
            $dueDate,
            new DateTimeImmutable(),
            $performedAt,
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
        ?DateTimeImmutable $paidAt
    ) : self
    {
        return new self(
            $id,
            $groupId,
            $payerId,
            $categoryId,
            $description,
            $amount,
            $dueDate,
            $createdAt,
            $performedAt,
            $paidAt
        );
    }

    public function assignId(int $id) : void
    {
        if ($this->id !== null) {
            throw new ValidationException('Id is already assigned');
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
}
