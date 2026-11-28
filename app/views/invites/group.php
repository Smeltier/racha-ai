<?php

/** @var \App\Http\Pagination $invitesPagination */
/** @var int $groupId */

$error = $error ?? null;

$title = 'Racha Aí (Convites do grupo)';
$showNavbar = true;

require __DIR__ . '/../partials/header.php';

?>

<main class="container">
    <section class="card form">
        <h1>Convidar para o grupo</h1>
        <p class="muted">Informe o email de uma pessoa cadastrada.</p>

        <?php if ($error !== null): ?>
            <div class="alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="form"
              method="post"
              action="<?= e(app_url('/groups/' . $groupId . '/invites')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="page" value="<?= $invitesPagination->currentPage ?>">

            <div class="form__group">
                <label class="label" for="email">Email</label>
                <input
                    class="field"
                    type="email"
                    id="email"
                    name="email"
                    maxlength="320"
                    autocomplete="email"
                    required
                >
            </div>

            <button class="btn btn--sm" type="submit">
                Enviar convite
            </button>
        </form>
    </section>

    <section class="card">
        <h2>Convites enviados</h2>

        <?php if ($invitesPagination->totalItems === 0): ?>
            <p class="muted">Nenhum convite foi enviado para este grupo.</p>
        <?php else: ?>
            <?php foreach ($invitesPagination->items as $inviteView): ?>
                <?php $invite = $inviteView->invite; ?>
                <div class="list-item invite-list-item">
                    <div>
                        <div class="list-item__title">
                            <?= e($inviteView->userName) ?>
                        </div>
                        <div class="muted">
                            <?= e($inviteView->userEmail) ?>
                        </div>

                        <div class="muted">
                            Status: <?= e($invite->getStatus()->value) ?>
                        </div>

                        <div class="muted">
                            Expira em
                            <?= e($invite->getExpiresAt()->format('d/m/Y H:i')) ?>
                        </div>
                    </div>

                    <?php if ($invite->isPending()): ?>
                        <form method="post"
                              action="<?= e(app_url('/invites/' . $invite->getId() . '/cancel')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="page" value="<?= $invitesPagination->currentPage ?>">
                            <button class="btn btn--sm btn--danger" type="submit">
                                Cancelar
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php
            $pagination = $invitesPagination;
            $paginationPath = '/groups/' . $groupId . '/invites';
            require __DIR__ . '/../partials/pagination.php';
            ?>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>