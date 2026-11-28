<?php

namespace App\Services;

use App\Exceptions\StateException;
use App\Models\Category\CategoryDAO;
use App\Models\Expenses\Expense;
use App\Models\Expenses\ExpenseDAO;
use App\Models\Expenses\Money;
use App\Models\Group\Group;
use App\Models\Group\GroupDAO;
use DateTimeImmutable;

final class ExpenseService
{
    public function __construct(
        private ExpenseDAO $expenseDao,
        private GroupDAO $groupDao,
        private CategoryDAO $categoryDao
    ) {}

    public function create(
        int $groupId,
        int $userId,
        int $payerId,
        ?int $categoryId,
        string $description,
        Money $amount,
        DateTimeImmutable $dueDate,
        DateTimeImmutable $performedAt,
        array $splits,
        ?DateTimeImmutable $paidAt = null
    ) : Expense {
        $group = $this->getGroupForMember($groupId, $userId);
        $this->validateParticipants($group, $payerId, array_keys($splits));
        $this->validateCategory($categoryId, $groupId);

        $expense = Expense::create(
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

        $this->expenseDao->insert($expense);

        return $expense;
    }

    public function createWithEqualSplits(
        int $groupId,
        int $userId,
        int $payerId,
        ?int $categoryId,
        string $description,
        Money $amount,
        DateTimeImmutable $dueDate,
        DateTimeImmutable $performedAt,
        array $userIds,
        ?DateTimeImmutable $paidAt = null
    ) : Expense {
        $group = $this->getGroupForMember($groupId, $userId);
        $this->validateParticipants($group, $payerId, $userIds);
        $this->validateCategory($categoryId, $groupId);

        $expense = Expense::createWithEqualSplits(
            $groupId,
            $payerId,
            $categoryId,
            $description,
            $amount,
            $dueDate,
            $performedAt,
            $userIds,
            $paidAt
        );

        $this->expenseDao->insert($expense);

        return $expense;
    }

    public function update(
        int $expenseId,
        int $userId,
        string $description,
        ?int $categoryId
    ) : Expense {
        $expense = $this->getExpenseForAdmin($expenseId, $userId);
        $this->validateCategory($categoryId, $expense->getGroupId());

        $expense->changeDescription($description);
        $expense->assignCategory($categoryId);

        $this->expenseDao->update($expense);

        return $expense;
    }

    public function delete(int $expenseId, int $userId) : void
    {
        $expense = $this->getExpenseForAdmin($expenseId, $userId);
        $this->expenseDao->delete($expense->getId());
    }

    public function findForGroup(int $expenseId, int $groupId, int $userId) : Expense
    {
        $this->getGroupForMember($groupId, $userId);

        $expense = $this->expenseDao->findById($expenseId);

        if ($expense === null || $expense->getGroupId() !== $groupId) {
            throw new StateException('Despesa não encontrada');
        }

        return $expense;
    }

    public function findByGroupId(int $groupId, int $userId) : array
    {
        $this->getGroupForMember($groupId, $userId);

        return $this->expenseDao->findByGroupId($groupId);
    }

    private function getExpenseForAdmin(int $expenseId, int $userId) : Expense
    {
        $expense = $this->expenseDao->findById($expenseId);

        if ($expense === null) {
            throw new StateException('Despesa não encontrada');
        }

        $group = $this->groupDao->findById($expense->getGroupId());

        if ($group === null || !$group->isAdmin($userId)) {
            throw new StateException('Despesa não encontrada');
        }

        return $expense;
    }

    private function getGroupForMember(int $groupId, int $userId) : Group
    {
        $group = $this->groupDao->findById($groupId);

        if ($group === null) {
            throw new StateException('Grupo não encontrado');
        }

        if (!$group->hasMember($userId)) {
            throw new StateException('Somente membros do grupo podem realizar esta ação');
        }

        return $group;
    }

    private function validateParticipants(
        Group $group,
        int $payerId,
        array $participantIds
    ) : void {
        if (!$group->hasMember($payerId)) {
            throw new StateException('O pagador precisa ser membro do grupo');
        }

        foreach ($participantIds as $participantId) {
            if (!is_int($participantId) || !$group->hasMember($participantId)) {
                throw new StateException('Todos os participantes precisam ser membros do grupo');
            }
        }
    }

    private function validateCategory(?int $categoryId, int $groupId) : void
    {
        if ($categoryId === null) {
            return;
        }

        $category = $this->categoryDao->findById($categoryId);

        if ($category === null || $category->getGroupId() !== $groupId) {
            throw new StateException('Categoria não encontrada');
        }
    }
}
