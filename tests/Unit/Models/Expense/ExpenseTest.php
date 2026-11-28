<?php

namespace Tests\Unit\Models\Expenses;

use App\Exceptions\ValidationException;
use App\Models\Expenses\Expense;
use App\Models\Expenses\ExpenseSplit;
use App\Models\Expenses\Money;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ExpenseTest extends TestCase
{
    private const GROUP_ID = 1;
    private const PAYER_ID = 2;

    public function testCreateAcceptsSplitsThatMatchTheExpenseAmount(): void
    {
        $expense = $this->createExpense([
            10 => Money::fromCents(100),
            11 => Money::fromCents(200),
        ]);

        $this->assertNull($expense->getId());
        $this->assertSame(300, $expense->getAmount()->cents());
        $this->assertSame(100, $expense->getSplits()[10]->getAmountOwed()->cents());
        $this->assertSame(200, $expense->getSplits()[11]->getAmountOwed()->cents());
        $this->assertNull($expense->getSplits()[10]->getSettledAt());
    }

    public function testCreateThrowsWhenSplitsAreEmpty(): void
    {
        $this->expectException(ValidationException::class);

        $this->createExpense([]);
    }

    public function testCreateThrowsWhenSplitTotalDoesNotMatchExpenseAmount(): void
    {
        $this->expectException(ValidationException::class);

        $this->createExpense([
            10 => Money::fromCents(100),
            11 => Money::fromCents(100),
        ]);
    }

    public function testReconstituteAcceptsSplitsThatMatchTheExpenseAmount(): void
    {
        $createdAt = new DateTimeImmutable('2026-10-01 12:00:00');
        $settledAt = new DateTimeImmutable('2026-10-02');
        $expense = Expense::reconstitute(
            20,
            self::GROUP_ID,
            self::PAYER_ID,
            null,
            'Dinner',
            Money::fromCents(300),
            new DateTimeImmutable('2026-10-03'),
            $createdAt,
            new DateTimeImmutable('2026-10-01'),
            [
                10 => new ExpenseSplit(10, Money::fromCents(100), $settledAt),
                11 => new ExpenseSplit(11, Money::fromCents(200)),
            ],
            null
        );

        $this->assertSame(20, $expense->getId());
        $this->assertSame($createdAt, $expense->getCreatedAt());
        $this->assertSame(100, $expense->getSplits()[10]->getAmountOwed()->cents());
        $this->assertSame($settledAt, $expense->getSplits()[10]->getSettledAt());
        $this->assertSame(200, $expense->getSplits()[11]->getAmountOwed()->cents());
        $this->assertNull($expense->getSplits()[11]->getSettledAt());
    }

    public function testReconstituteThrowsWhenSplitTotalDoesNotMatchExpenseAmount(): void
    {
        $this->expectException(ValidationException::class);

        Expense::reconstitute(
            20,
            self::GROUP_ID,
            self::PAYER_ID,
            null,
            'Dinner',
            Money::fromCents(300),
            new DateTimeImmutable('2026-10-02'),
            new DateTimeImmutable('2026-10-01 12:00:00'),
            new DateTimeImmutable('2026-10-01'),
            [
                10 => new ExpenseSplit(10, Money::fromCents(100)),
                11 => new ExpenseSplit(11, Money::fromCents(100)),
            ],
            null
        );
    }

    public function testReconstituteThrowsWhenAUserAppearsInMoreThanOneSplit(): void
    {
        $this->expectException(ValidationException::class);

        Expense::reconstitute(
            20,
            self::GROUP_ID,
            self::PAYER_ID,
            null,
            'Dinner',
            Money::fromCents(300),
            new DateTimeImmutable('2026-10-02'),
            new DateTimeImmutable('2026-10-01 12:00:00'),
            new DateTimeImmutable('2026-10-01'),
            [
                new ExpenseSplit(10, Money::fromCents(100)),
                new ExpenseSplit(10, Money::fromCents(200)),
            ],
            null
        );
    }

    public function testSettleSplitReplacesTheSplitWithASettledInstance(): void
    {
        $expense = $this->createExpense([
            10 => Money::fromCents(100),
            11 => Money::fromCents(200),
        ]);
        $originalSplit = $expense->getSplits()[10];
        $settledAt = new DateTimeImmutable('2026-10-02');

        $expense->settleSplit(10, $settledAt);

        $this->assertNull($originalSplit->getSettledAt());
        $this->assertSame($settledAt, $expense->getSplits()[10]->getSettledAt());
        $this->assertSame(100, $expense->getSplits()[10]->getAmountOwed()->cents());
    }

    public function testSettleSplitThrowsWhenUserDoesNotParticipate(): void
    {
        $expense = $this->createExpense([
            10 => Money::fromCents(300),
        ]);

        $this->expectException(ValidationException::class);

        $expense->settleSplit(11, new DateTimeImmutable('2026-10-02'));
    }

    public function testCreateWithEqualSplitsDistributesRemainderWithoutLosingCents(): void
    {
        $expense = Expense::createWithEqualSplits(
            self::GROUP_ID,
            self::PAYER_ID,
            null,
            'Dinner',
            Money::fromCents(5),
            new DateTimeImmutable('2026-10-02'),
            new DateTimeImmutable('2026-10-01'),
            [10, 11, 12]
        );

        $splits = $expense->getSplits();

        $this->assertSame(2, $splits[10]->getAmountOwed()->cents());
        $this->assertSame(2, $splits[11]->getAmountOwed()->cents());
        $this->assertSame(1, $splits[12]->getAmountOwed()->cents());
        $this->assertSame(5, array_sum(array_map(
            static fn (ExpenseSplit $split): int => $split->getAmountOwed()->cents(),
            $splits
        )));
    }

    public function testCreateWithEqualSplitsAcceptsOneCentPerUser(): void
    {
        $expense = Expense::createWithEqualSplits(
            self::GROUP_ID,
            self::PAYER_ID,
            null,
            'Dinner',
            Money::fromCents(2),
            new DateTimeImmutable('2026-10-02'),
            new DateTimeImmutable('2026-10-01'),
            [10, 11]
        );

        $splits = $expense->getSplits();

        $this->assertSame(1, $splits[10]->getAmountOwed()->cents());
        $this->assertSame(1, $splits[11]->getAmountOwed()->cents());
    }

    public function testCreateWithEqualSplitsThrowsWhenItWouldCreateZeroCentSplits(): void
    {
        $this->expectException(ValidationException::class);

        Expense::createWithEqualSplits(
            self::GROUP_ID,
            self::PAYER_ID,
            null,
            'Dinner',
            Money::fromCents(1),
            new DateTimeImmutable('2026-10-02'),
            new DateTimeImmutable('2026-10-01'),
            [10, 11]
        );
    }

    public function testCreateWithEqualSplitsThrowsWhenNoUsersAreProvided(): void
    {
        $this->expectException(ValidationException::class);

        Expense::createWithEqualSplits(
            self::GROUP_ID,
            self::PAYER_ID,
            null,
            'Dinner',
            Money::fromCents(300),
            new DateTimeImmutable('2026-10-02'),
            new DateTimeImmutable('2026-10-01'),
            []
        );
    }

    private function createExpense(array $splits): Expense
    {
        return Expense::create(
            self::GROUP_ID,
            self::PAYER_ID,
            null,
            'Dinner',
            Money::fromCents(300),
            new DateTimeImmutable('2026-10-02'),
            new DateTimeImmutable('2026-10-01'),
            $splits
        );
    }
}
