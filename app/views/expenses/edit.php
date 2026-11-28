<?php

/** @var \App\Services\GroupView $groupView */
/** @var \App\Models\Expenses\Expense $expense */
/** @var \App\Models\Category\Category[] $categories */

$group = $groupView->group;
$error = $error ?? null;
$oldInput = $oldInput ?? [];
$description = $oldInput['description'] ?? $expense->getDescription();
$description = is_string($description) ? $description : $expense->getDescription();
$categoryId = $oldInput['category_id'] ?? (string) ($expense->getCategoryId() ?? '');
$categoryId = is_string($categoryId) ? $categoryId : '';
$showNavbar = true;
$title = 'Editar despesa (' . $group->getName() . ')';

require __DIR__ . '/../partials/header.php';
?>

<main class="container">
    <section class="card">
        <a href="<?= e(app_url('/groups/' . $group->getId())) ?>">← Voltar para o grupo</a>
        <h1>Editar despesa</h1>

        <?php if ($error !== null): ?>
            <div class="alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
    </section>

    <section class="card form">
        <form method="post"
              action="<?= e(app_url('/groups/' . $group->getId() . '/expenses/' . $expense->getId())) ?>">
            <?= csrf_field() ?>

            <div class="form__group">
                <label class="label" for="description">Descrição</label>
                <input class="field"
                       id="description"
                       name="description"
                       type="text"
                       maxlength="255"
                       value="<?= e($description) ?>"
                       required>
            </div>

            <div class="form__group">
                <label class="label" for="category_id">Categoria</label>
                <select class="field" id="category_id" name="category_id">
                    <option value="">Sem categoria</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e((string) $category->getId()) ?>"
                            <?= $categoryId === (string) $category->getId() ? 'selected' : '' ?>>
                            <?= e($category->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="btn" type="submit">Salvar alterações</button>
        </form>
    </section>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
