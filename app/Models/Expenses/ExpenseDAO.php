<?php

namespace App\Models\Expenses;

use App\Exceptions\PersistenceException;
use App\Exceptions\StateException;
use DateTimeImmutable;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class ExpenseDAO
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function insert(Expense $expense) : void
    {
        if ($expense->getId() !== null) {
            throw new StateException('A despesa já foi persistida');
        }

        $ownsTransaction = !$this->pdo->inTransaction();

        try {
            if ($ownsTransaction) {
                $this->pdo->beginTransaction();
            }

            $stmt = $this->pdo->prepare("
                INSERT INTO expenses (
                    group_id,
                    payer_id,
                    category_id,
                    description,
                    amount_cents,
                    created_at,
                    performed_at,
                    due_date,
                    paid_at
                ) VALUES (
                    :group_id,
                    :payer_id,
                    :category_id,
                    :description,
                    :amount_cents,
                    :created_at,
                    :performed_at,
                    :due_date,
                    :paid_at
                )
            ");

            $this->execute($stmt, [
                ':group_id' => $expense->getGroupId(),
                ':payer_id' => $expense->getPayerId(),
                ':category_id' => $expense->getCategoryId(),
                ':description' => $expense->getDescription(),
                ':amount_cents' => $expense->getAmount()->cents(),
                ':created_at' => $expense->getCreatedAt()->format('Y-m-d H:i:s'),
                ':performed_at' => $expense->getPerformedAt()->format('Y-m-d'),
                ':due_date' => $expense->getDueDate()->format('Y-m-d'),
                ':paid_at' => $expense->getPaidAt()?->format('Y-m-d'),
            ]);

            $id = (int) $this->pdo->lastInsertId();
            $this->insertSplits($id, $expense->getSplits());

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            $expense->assignId($id);
        } catch (Throwable $e) {
            $this->rollbackIfOwned($ownsTransaction);

            if ($e instanceof PDOException) {
                throw new PersistenceException('Erro de persistência no banco de dados.', 0, $e);
            }

            throw $e;
        }
    }

    public function update(Expense $expense) : void
    {
        $id = $expense->getId();

        if ($id === null) {
            throw new StateException('A despesa ainda não foi persistida');
        }

        $ownsTransaction = !$this->pdo->inTransaction();

        try {
            if ($ownsTransaction) {
                $this->pdo->beginTransaction();
            }

            $stmt = $this->pdo->prepare("
                UPDATE expenses
                SET group_id = :group_id,
                    payer_id = :payer_id,
                    category_id = :category_id,
                    description = :description,
                    amount_cents = :amount_cents,
                    performed_at = :performed_at,
                    due_date = :due_date,
                    paid_at = :paid_at
                WHERE id = :id
            ");

            $this->execute($stmt, [
                ':id' => $id,
                ':group_id' => $expense->getGroupId(),
                ':payer_id' => $expense->getPayerId(),
                ':category_id' => $expense->getCategoryId(),
                ':description' => $expense->getDescription(),
                ':amount_cents' => $expense->getAmount()->cents(),
                ':performed_at' => $expense->getPerformedAt()->format('Y-m-d'),
                ':due_date' => $expense->getDueDate()->format('Y-m-d'),
                ':paid_at' => $expense->getPaidAt()?->format('Y-m-d'),
            ]);

            $this->deleteSplits($id);
            $this->insertSplits($id, $expense->getSplits());

            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (Throwable $e) {
            $this->rollbackIfOwned($ownsTransaction);

            if ($e instanceof PDOException) {
                throw new PersistenceException('Erro de persistência no banco de dados.', 0, $e);
            }

            throw $e;
        }
    }

    public function delete(int $id) : void
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM expenses
            WHERE id = :id
        ");

        $this->execute($stmt, [':id' => $id]);
    }

    public function findById(int $id) : ?Expense
    {
        $stmt = $this->pdo->prepare("
            SELECT id, group_id, payer_id, category_id, description,
                   amount_cents, created_at, performed_at, due_date, paid_at
            FROM expenses
            WHERE id = :id
        ");

        $this->execute($stmt, [':id' => $id]);

        $tuple = $stmt->fetch(PDO::FETCH_ASSOC);

        return $tuple === false ? null : $this->mapTuple($tuple);
    }

    public function findByGroupId(int $groupId) : array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, group_id, payer_id, category_id, description,
                amount_cents, created_at, performed_at, due_date, paid_at
            FROM expenses
            WHERE group_id = :group_id
            ORDER BY performed_at DESC, id DESC
        ");

        $this->execute($stmt, [':group_id' => $groupId]);

        $expenses = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $tuple) {
            $expenses[] = $this->mapTuple($tuple);
        }

        return $expenses;
    }

    private function insertSplits(int $expenseId, array $splits) : void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO expense_splits (
                expense_id,
                user_id,
                amount_owed_cents,
                settled_at
            ) VALUES (
                :expense_id,
                :user_id,
                :amount_owed_cents,
                :settled_at
            )
        ");

        foreach ($splits as $split) {
            $this->execute($stmt, [
                ':expense_id' => $expenseId,
                ':user_id' => $split->getUserId(),
                ':amount_owed_cents' => $split->getAmountOwed()->cents(),
                ':settled_at' => $split->getSettledAt()?->format('Y-m-d'),
            ]);
        }
    }

    private function deleteSplits(int $expenseId) : void
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM expense_splits
            WHERE expense_id = :expense_id
        ");

        $this->execute($stmt, [':expense_id' => $expenseId]);
    }

    private function mapTuple(array $tuple) : Expense
    {
        $stmt = $this->pdo->prepare("
            SELECT user_id, amount_owed_cents, settled_at
            FROM expense_splits
            WHERE expense_id = :expense_id
            ORDER BY user_id
        ");

        $this->execute($stmt, [':expense_id' => (int) $tuple['id']]);

        $splits = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $splitTuple) {
            $splits[] = new ExpenseSplit(
                (int) $splitTuple['user_id'],
                Money::fromCents((int) $splitTuple['amount_owed_cents']),
                $splitTuple['settled_at'] === null
                    ? null
                    : new DateTimeImmutable($splitTuple['settled_at'])
            );
        }

        return Expense::reconstitute(
            (int) $tuple['id'],
            (int) $tuple['group_id'],
            (int) $tuple['payer_id'],
            $tuple['category_id'] === null ? null : (int) $tuple['category_id'],
            $tuple['description'],
            Money::fromCents((int) $tuple['amount_cents']),
            new DateTimeImmutable($tuple['due_date']),
            new DateTimeImmutable($tuple['created_at']),
            new DateTimeImmutable($tuple['performed_at']),
            $splits,
            $tuple['paid_at'] === null
                ? null
                : new DateTimeImmutable($tuple['paid_at'])
        );
    }

    private function execute(PDOStatement $statement, array $parameters) : void
    {
        try {
            $statement->execute($parameters);
        } catch (PDOException $e) {
            throw new PersistenceException('Erro de persistência no banco de dados.', 0, $e);
        }
    }

    private function rollbackIfOwned(bool $ownsTransaction) : void
    {
        if (!$ownsTransaction || !$this->pdo->inTransaction()) {
            return;
        }

        try {
            $this->pdo->rollBack();
        } catch (PDOException $e) {
            throw new PersistenceException('Erro ao reverter a transação no banco de dados.', 0, $e);
        }
    }
}
