<?php

use App\Models\Expenses\Money;

/** @var int $userId */
/** @var \App\Services\GroupView $groupView */
/** @var \App\Models\Expenses\Expense[] $expenses */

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
        </p>
        <?php if ($error !== null): ?>
            <div class="alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($group->isAdmin($userId)): ?>
            <div class="group-actions">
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
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Despesas (<?= count($expenses) ?>)</h2>

        <?php if ($expenses === []): ?>
            <p class="muted">Nenhuma despesa registrada.</p>
        <?php else: ?>
            <?php foreach ($expenses as $expense): ?>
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
                                    <button class="btn btn--sm btn--danger" type="submit">Remover</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <details class="card group-members">
        <summary class="group-members__summary">Membros (<?= $group->memberCount() ?>)</summary>

        <?php foreach ($groupView->members as $memberView): ?>
            <?php $member = $memberView->member; ?>
            <div class="list-item">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div>
                        <div class="list-item__title"><?= e($memberView->userName) ?></div>
                        <div class="muted">
                            Desde <?= e($member->joinedAt->format('d/m/Y')) ?>
                        </div>
                    </div>
                    <span class="badge">
                        <?= $member->isAdmin() ? 'Administrador' : 'Membro' ?>
                    </span>
                </div>
                <?php if ($group->isAdmin($userId) && $member->userId !== $userId): ?>
                    <div class="member-actions">
                        <?php if ($member->isAdmin()): ?>
                            <form method="post" action="<?= e(app_url('/groups/' . $group->getId() . '/members/' . $member->userId . '/demote')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn--sm btn--ghost" type="submit">Rebaixar</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="<?= e(app_url('/groups/' . $group->getId() . '/members/' . $member->userId . '/promote')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn--sm" type="submit">Promover</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= e(app_url('/groups/' . $group->getId() . '/members/' . $member->userId . '/remove')) ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn--sm btn--danger" type="submit">Remover</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </details>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
