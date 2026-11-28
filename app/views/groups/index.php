<?php

/** @var \App\Http\Pagination $groupsPagination */

$title = 'Racha Aí (Grupos)';
$showNavbar = true;

require __DIR__ . '/../partials/header.php';

?>

<main class="container">
    <section class="card row">
        <div>
            <h1>Meus grupos</h1>
            <p class="muted">Organize as despesas compartilhadas em um só lugar.</p>
        </div>

        <button class="btn btn--sm" type="button" onclick="window.location.href='<?= e(app_url('/groups/create')) ?>'">Criar grupo</button>
    </section>

    <section class="card">
        <h2>Grupos dos quais participo</h2>

        <?php if ($groupsPagination->totalItems === 0): ?>
            <p class="muted">Você ainda não participa de nenhum grupo.</p>
        <?php else: ?>
            <?php foreach ($groupsPagination->items as $group): ?>
                <div class="list-item">
                    <div>
                        <div class="list-item__title">
                            <a href="<?= e(app_url('/groups/' . $group->getId())) ?>">
                                <?= e($group->getName()) ?>
                            </a>
                        </div>
                        <div class="muted"><?= $group->memberCount() ?> participante(s)</div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php
            $pagination = $groupsPagination;
            $paginationPath = '/groups';
            require __DIR__ . '/../partials/pagination.php';
            ?>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
