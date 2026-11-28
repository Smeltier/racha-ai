<?php

namespace App\Models\Expenses;

use PDO;
use PDOException;

final class ExpenseDAO
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function insert(Expense $expense) : void
    {
    }

    public function update(Expense $expense) : void
    {
    }

    public function delete(int $id) : void
    {
    }

    // private function mapTuple() : Expense
    // {
    // }
}
