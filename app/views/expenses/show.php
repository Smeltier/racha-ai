<?php

use App\Models\Expenses\Money;

/** @var \App\Services\GroupView $groupView */
/** @var \App\Models\Expenses\Expense $expense */

$group = $groupView->group;
$memberNames = [];
foreach ($groupView->members as $memberView) {
    $memberNames[$memberView->member->userId] = $memberView->userName;
}

$memberName = static fn (int $memberId): string => $memberNames[$memberId] ?? 'Membro #' . $memberId;
$formatMoney = static function (Money $money): string {
    $cents = $money->cents();
    $whole = number_format(intdiv($cents, 100), 0, ',', '.');
    $fraction = str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);

    return 'R$ ' . $whole . ',' . $fraction;
};

$showNavbar = true;
$title = 'Despesa (' . $group->getName() . ')';

require __DIR__ . '/../partials/header.php';
?>

<main class="container">
    <section class="card">
        <a href="<?= e(app_url('/groups/' . $group->getId())) ?>">← Voltar para o grupo</a>
        <h1><?= e($expense->getDescription()) ?></h1>
        <p>Total: <?= e($formatMoney($expense->getAmount())) ?></p>
        <p class="muted">
            Realizada em <?= e($expense->getPerformedAt()->format('d/m/Y')) ?>;
            vence em <?= e($expense->getDueDate()->format('d/m/Y')) ?>
        </p>
        <p>Pago inicialmente por <?= e($memberName($expense->getPayerId())) ?></p>
    </section>

    <section class="card">
        <h2>Divisão da despesa</h2>
        <ul>
            <?php foreach ($expense->getSplits() as $split): ?>
                <li>
                    <?= e($memberName($split->getUserId())) ?>:
                    <?= e($formatMoney($split->getAmountOwed())) ?>
                    <?php if ($split->getSettledAt() !== null): ?>
                        — Pago em <?= e($split->getSettledAt()->format('d/m/Y')) ?>
                    <?php else: ?>
                        — Pendente
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
