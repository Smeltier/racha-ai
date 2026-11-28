<?php

use App\Models\Expenses\Money;

/** @var int $userId */
/** @var \App\Services\GroupView $groupView */
/** @var \App\Http\Pagination $expensesPagination */

$group = $groupView->group;
$title = 'Racha Aí (' . $group->getName() . ')';
$showNavbar = true;
$error = $error ?? null;

$formatMoney = static function (Money $money): string {
    $cents = $money->cents();
    $whole = number_format(intdiv($cents, 100), 0, ',', '.');
    $fraction = str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);

    return 'R$ ' . $whole . ',' . $fraction;
};

require __DIR__ . '/../partials/header.php';

?>

<main class="container">
    <section class="card">
        <a href="<?= e(app_url('/groups')) ?>">← Voltar para grupos</a>
        <h1><?= e($group->getName()) ?></h1>
        <p class="muted">
            Criado em <?= e($group->getCreatedAt()->format('d/m/Y H:i')) ?>
            <br>Número de membros: <?= $group->memberCount() ?>
        </p>
        <?php if ($error !== null): ?>
            <div class="alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <div class="group-actions">
            <a class="btn btn--sm" href="<?= e(app_url('/groups/' . $group->getId() . '/members')) ?>">
                Membros
            </a>
            <?php if ($group->isAdmin($userId)): ?>
                <a class="btn btn--sm" href="<?= e(app_url('/groups/' . $group->getId() . '/expenses')) ?>">
                    Despesas do grupo
                </a>
                <a class="btn btn--sm" href="<?= e(app_url('/groups/' . $group->getId() . '/invites')) ?>">
                    Gerenciar convites
                </a>
                <a class="btn btn--sm" href="<?= e(app_url('/groups/' . $group->getId() . '/categories')) ?>">
                    Gerenciar categorias
                </a>
                <a class="btn btn--sm btn--ghost" href="<?= e(app_url('/groups/' . $group->getId() . '/edit')) ?>">
                    Editar grupo
                </a>
                <a class="btn btn--sm btn--danger" href="<?= e(app_url('/groups/' . $group->getId() . '/leave')) ?>">
                    Sair do grupo
                </a>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <h2>Despesas (<?= $expensesPagination->totalItems ?>)</h2>

        <?php if ($expensesPagination->totalItems === 0): ?>
            <p class="muted">Nenhuma despesa registrada.</p>
        <?php else: ?>
            <?php foreach ($expensesPagination->items as $expense): ?>
                <article class="list-item">
                    <div>
                        <h3 class="list-item__title"><?= e($expense->getDescription()) ?></h3>
                        <p>Total: <?= e($formatMoney($expense->getAmount())) ?></p>
                        <p class="muted">
                            Realizada em <?= e($expense->getPerformedAt()->format('d/m/Y')) ?>;
                            vence em <?= e($expense->getDueDate()->format('d/m/Y')) ?>
                        </p>
                    </div>
                    <?php if ($expense->getId() !== null): ?>
                        <div class="expense-actions">
                            <a class="btn btn--sm btn--ghost"
                               href="<?= e(app_url('/groups/' . $group->getId() . '/expenses/' . $expense->getId())) ?>">
                                Mais informações
                            </a>
                            <?php if ($group->isAdmin($userId)): ?>
                                <a class="btn btn--sm btn--ghost"
                                   href="<?= e(app_url('/groups/' . $group->getId() . '/expenses/' . $expense->getId() . '/edit')) ?>">
                                    Editar
                                </a>
                                <form method="post"
                                      action="<?= e(app_url('/groups/' . $group->getId() . '/expenses/' . $expense->getId() . '/delete')) ?>"
                                      onsubmit="return confirm('Excluir esta despesa?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="expenses_page" value="<?= $expensesPagination->currentPage ?>">
                                    <button class="btn btn--sm btn--danger" type="submit">Remover</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            <?php
            $pagination = $expensesPagination;
            $paginationPath = '/groups/' . $group->getId();
            require __DIR__ . '/../partials/pagination.php';
            ?>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
