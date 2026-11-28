<?php if ($pagination->totalPages > 1): ?>
    <?php
    $paginationUrlForPage = static function (int $page) use ($pagination, $paginationPath): string {
        $query = $_GET;
        $query[$pagination->queryParameter] = $page;

        return app_url($paginationPath . '?' . http_build_query($query));
    };
    $firstItem = ($pagination->currentPage - 1) * $pagination->perPage + 1;
    $lastItem = min($pagination->currentPage * $pagination->perPage, $pagination->totalItems);
    ?>
    <nav class="pagination" aria-label="Paginação">
        <span class="pagination__summary">
            Mostrando <?= $firstItem ?>–<?= $lastItem ?> de <?= $pagination->totalItems ?>
        </span>
        <div class="pagination__controls">
            <?php if ($pagination->currentPage > 1): ?>
                <a class="btn btn--sm btn--ghost"
                   href="<?= e($paginationUrlForPage($pagination->currentPage - 1)) ?>"
                   rel="prev">Anterior</a>
            <?php endif; ?>
            <span class="pagination__page">
                Página <?= $pagination->currentPage ?> de <?= $pagination->totalPages ?>
            </span>
            <?php if ($pagination->currentPage < $pagination->totalPages): ?>
                <a class="btn btn--sm btn--ghost"
                   href="<?= e($paginationUrlForPage($pagination->currentPage + 1)) ?>"
                   rel="next">Próxima</a>
            <?php endif; ?>
        </div>
    </nav>
<?php endif; ?>
