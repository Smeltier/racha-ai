<?php

namespace App\Controllers;

use App\Exceptions\GroupNotFoundException;
use App\Exceptions\StateException;
use App\Exceptions\ValidationException;
use App\Http\Session;
use App\Models\Expenses\Money;
use App\Services\CategoryService;
use App\Services\ExpenseService;
use App\Services\GroupService;
use DateTimeImmutable;

final class ExpenseController extends BaseController
{
    public function __construct(
        private ExpenseService $expenseService,
        private GroupService $groupService,
        private CategoryService $categoryService,
        Session $session
    ) {
        parent::__construct($session);
    }

    public function showExpenses(int $groupId) : void
    {
        $userId = $this->requireLogin();
        $this->renderExpenses($groupId, $userId);
    }

    public function showEdit(int $groupId, int $expenseId) : void
    {
        $userId = $this->requireLogin();
        $this->renderExpenseEdit($groupId, $expenseId, $userId);
    }

    public function showDetails(int $groupId, int $expenseId) : void
    {
        $userId = $this->requireLogin();

        try {
            $groupView = $this->groupService->findByIdViewForUser($groupId, $userId);
            $expense = $this->expenseService->findForGroup($expenseId, $groupId, $userId);
        } catch (GroupNotFoundException | StateException) {
            http_response_code(404);
            echo 'Despesa não encontrada';
            return;
        }

        $this->render('expenses/show', [
            'groupView' => $groupView,
            'expense' => $expense,
        ]);
    }

    public function create(int $groupId) : void
    {
        $userId = $this->requireLogin();

        try {
            $description = $this->input('description');
            $amount = $this->parseMoney($this->input('amount'));
            $payerId = $this->parsePositiveInt(
                $this->input('payer_id'),
                'Pagador inválido'
            );
            $categoryId = $this->parseCategoryId();
            $performedAt = $this->parseDate($this->input('performed_at'));
            $dueDate = $this->parseDate($this->input('due_date'));
            $splitMode = $this->input('split_mode');

            if ($splitMode === 'equal') {
                $userIds = array_map(
                    fn ($value): int => $this->parsePositiveInt($value, 'Participante inválido'),
                    $this->arrayInput('user_ids')
                );

                $this->expenseService->createWithEqualSplits(
                    $groupId,
                    $userId,
                    $payerId,
                    $categoryId,
                    $description,
                    $amount,
                    $dueDate,
                    $performedAt,
                    $userIds
                );
            } elseif ($splitMode === 'custom') {
                $splits = $this->parseCustomSplits();

                $this->expenseService->create(
                    $groupId,
                    $userId,
                    $payerId,
                    $categoryId,
                    $description,
                    $amount,
                    $dueDate,
                    $performedAt,
                    $splits
                );
            } else {
                throw new ValidationException('Tipo de divisão inválido');
            }
        } catch (ValidationException | StateException $e) {
            $this->renderExpenses($groupId, $userId, $e->getMessage(), $_POST);
            return;
        }

        $this->redirect('/groups/' . $groupId);
    }

    public function update(int $groupId, int $expenseId) : void
    {
        $userId = $this->requireLogin();

        try {
            $this->expenseService->findForGroup($expenseId, $groupId, $userId);
            $categoryId = $this->parseCategoryId();

            $this->expenseService->update(
                $expenseId,
                $userId,
                $this->input('description'),
                $categoryId
            );
        } catch (ValidationException | StateException $e) {
            $this->renderExpenseEdit($groupId, $expenseId, $userId, $e->getMessage(), $_POST);
            return;
        }

        $this->redirect('/groups/' . $groupId);
    }

    public function delete(int $groupId, int $expenseId) : void
    {
        $userId = $this->requireLogin();

        try {
            $this->expenseService->findForGroup($expenseId, $groupId, $userId);
            $this->expenseService->delete($expenseId, $userId);
        } catch (StateException $e) {
            $this->renderExpenses($groupId, $userId, $e->getMessage());
            return;
        }

        $this->redirect('/groups/' . $groupId);
    }

    private function renderExpenses(
        int $groupId,
        int $userId,
        ?string $error = null,
        array $oldInput = []
    ) : void {
        try {
            $groupView = $this->groupService->findByIdViewForUser($groupId, $userId);
            $categories = $this->categoryService->findForGroup($groupId, $userId);
        } catch (GroupNotFoundException | StateException) {
            http_response_code(404);
            echo 'Grupo não encontrado';
            return;
        }

        $this->render('expenses/index', [
            'groupView' => $groupView,
            'categories' => $categories,
            'userId' => $userId,
            'error' => $error,
            'oldInput' => $oldInput,
        ]);
    }

    private function renderExpenseEdit(
        int $groupId,
        int $expenseId,
        int $userId,
        ?string $error = null,
        array $oldInput = []
    ) : void {
        try {
            $groupView = $this->groupService->findByIdViewForUser($groupId, $userId);

            if (!$groupView->group->isAdmin($userId)) {
                throw new StateException('Despesa não encontrada');
            }

            $expense = $this->expenseService->findForGroup($expenseId, $groupId, $userId);
            $categories = $this->categoryService->findForGroup($groupId, $userId);
        } catch (GroupNotFoundException | StateException) {
            http_response_code(404);
            echo 'Despesa não encontrada';
            return;
        }

        $this->render('expenses/edit', [
            'groupView' => $groupView,
            'expense' => $expense,
            'categories' => $categories,
            'error' => $error,
            'oldInput' => $oldInput,
        ]);
    }

    private function parseCustomSplits() : array
    {
        $rawSplits = $this->arrayInput('splits');
        $splits = [];

        foreach ($rawSplits as $rawUserId => $rawAmount) {
            $userId = $this->parsePositiveInt($rawUserId, 'Participante inválido');

            if (!is_string($rawAmount)) {
                throw new ValidationException('Valor de parcela inválido');
            }

            if (trim($rawAmount) === '') {
                continue;
            }

            $splits[$userId] = $this->parseMoney($rawAmount);
        }

        return $splits;
    }

    private function parseCategoryId() : ?int
    {
        $value = $_POST['category_id'] ?? '';

        if (!is_string($value)) {
            throw new ValidationException('Categoria inválida');
        }

        $value = trim($value);

        return $value === ''
            ? null
            : $this->parsePositiveInt($value, 'Categoria inválida');
    }

    private function parseMoney(string $value) : Money
    {
        $value = trim($value);

        if (!preg_match('/^(\d+)(?:[.,](\d{1,2}))?$/D', $value, $matches)) {
            throw new ValidationException('Informe um valor monetário válido, com até duas casas decimais');
        }

        $wholeString = ltrim($matches[1], '0');
        $wholeString = $wholeString === '' ? '0' : $wholeString;
        $whole = filter_var($wholeString, FILTER_VALIDATE_INT);

        if ($whole === false || $whole > intdiv(PHP_INT_MAX, 100)) {
            throw new ValidationException('Valor monetário fora do limite permitido');
        }

        $fraction = (int) str_pad($matches[2] ?? '', 2, '0');
        $baseCents = $whole * 100;

        if ($fraction > PHP_INT_MAX - $baseCents) {
            throw new ValidationException('Valor monetário fora do limite permitido');
        }

        $cents = $baseCents + $fraction;

        if ($cents <= 0) {
            throw new ValidationException('O valor deve ser maior que zero');
        }

        return Money::fromCents($cents);
    }

    private function parseDate(string $value) : DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', trim($value));
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== trim($value)
        ) {
            throw new ValidationException('Informe uma data válida');
        }

        return $date;
    }

    private function parsePositiveInt(mixed $value, string $message) : int
    {
        if (!is_string($value) && !is_int($value)) {
            throw new ValidationException($message);
        }

        $parsed = filter_var($value, FILTER_VALIDATE_INT);

        if ($parsed === false || $parsed <= 0) {
            throw new ValidationException($message);
        }

        return $parsed;
    }

    private function arrayInput(string $key) : array
    {
        $value = $_POST[$key] ?? [];

        if (!is_array($value)) {
            throw new ValidationException('Formato de formulário inválido');
        }

        return $value;
    }
}
