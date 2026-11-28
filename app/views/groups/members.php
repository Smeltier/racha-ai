<?php

/** @var int $userId */
/** @var \App\Services\GroupView $groupView */
/** @var \App\Http\Pagination $membersPagination */

$group = $groupView->group;
$title = 'Membros (' . $group->getName() . ')';
$showNavbar = true;
$error = $error ?? null;

require __DIR__ . '/../partials/header.php';

?>

<main class="container">
    <section class="card">
        <a href="<?= e(app_url('/groups/' . $group->getId())) ?>">← Voltar para o grupo</a>
        <h1>Membros de <?= e($group->getName()) ?></h1>
        <p class="muted">Número de membros: <?= $membersPagination->totalItems ?></p>

        <?php if ($error !== null): ?>
            <div class="alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
    </section>

    <?php if ($group->isAdmin($userId)): ?>
        <section class="card row">
            <div>
                <h2>Gerenciar convites</h2>
                <p class="muted">Convide pessoas para participar deste grupo.</p>
            </div>
            <a class="btn btn--sm" href="<?= e(app_url('/groups/' . $group->getId() . '/invites')) ?>">
                Gerenciar convites
            </a>
        </section>
    <?php endif; ?>

    <section class="card">
        <?php foreach ($membersPagination->items as $memberView): ?>
            <?php $member = $memberView->member; ?>
            <div class="list-item">
                <div>
                    <div class="list-item__title"><?= e($memberView->userName) ?></div>
                    <div class="muted">Desde <?= e($member->joinedAt->format('d/m/Y')) ?></div>
                </div>
                <span class="badge">
                    <?= $member->isAdmin() ? 'Administrador' : 'Membro' ?>
                </span>

                <?php if ($group->isAdmin($userId) && $member->userId !== $userId): ?>
                    <div class="member-actions">
                        <?php if ($member->isAdmin()): ?>
                            <form method="post" action="<?= e(app_url('/groups/' . $group->getId() . '/members/' . $member->userId . '/demote')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="members_page" value="<?= $membersPagination->currentPage ?>">
                                <button class="btn btn--sm btn--ghost" type="submit">Rebaixar</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="<?= e(app_url('/groups/' . $group->getId() . '/members/' . $member->userId . '/promote')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="members_page" value="<?= $membersPagination->currentPage ?>">
                                <button class="btn btn--sm" type="submit">Promover</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= e(app_url('/groups/' . $group->getId() . '/members/' . $member->userId . '/remove')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="members_page" value="<?= $membersPagination->currentPage ?>">
                            <button class="btn btn--sm btn--danger" type="submit">Remover</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php
        $pagination = $membersPagination;
        $paginationPath = '/groups/' . $group->getId() . '/members';
        require __DIR__ . '/../partials/pagination.php';
        ?>
    </section>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
