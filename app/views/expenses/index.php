<?php

use App\Models\Expenses\Money;

/** @var \App\Services\GroupView $groupView */
/** @var \App\Models\Expenses\Expense[] $expenses */
/** @var \App\Models\Category\Category[] $categories */
/** @var int $userId */

$group = $groupView->group;
$error = $error ?? null;
$oldInput = $oldInput ?? [];
$showNavbar = true;
$title = 'Despesas (' . $group->getName() . ')';

$oldString = static function (string $key, string $default = '') use ($oldInput): string {
    $value = $oldInput[$key] ?? $default;
    return is_string($value) ? $value : $default;
};

$oldCategoryId = $oldString('category_id');
$oldPayerId = $oldString('payer_id', (string) $userId);
$oldSplitMode = $oldString('split_mode', 'custom');
$oldUserIds = $oldInput['user_ids'] ?? [];
$oldSplits = $oldInput['splits'] ?? [];

if (!is_array($oldUserIds)) {
    $oldUserIds = [];
}

if (!is_array($oldSplits)) {
    $oldSplits = [];
}

$formatMoney = static function (Money $money): string {
    $cents = $money->cents();
    $whole = number_format(intdiv($cents, 100), 0, ',', '.');
    $fraction = str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);

    return 'R$ ' . $whole . ',' . $fraction;
};

$categoryById = [];
foreach ($categories as $category) {
    $categoryById[$category->getId()] = $category;
}

require __DIR__ . '/../partials/header.php';
?>

<main class="container">
    <section class="card">
        <a href="<?= e(app_url('/groups/' . $group->getId())) ?>">Voltar para o grupo</a>
        <h1>Despesas de <?= e($group->getName()) ?></h1>

        <?php if ($error !== null): ?>
            <div class="alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
    </section>

    <section class="card form">
        <h2>Registrar despesa</h2>

        <form method="post" action="<?= e(app_url('/groups/' . $group->getId() . '/expenses')) ?>">
            <?= csrf_field() ?>

            <div class="form__group">
                <label class="label" for="description">Descrição</label>
                <input class="field"
                       id="description"
                       name="description"
                       type="text"
                       maxlength="255"
                       value="<?= e($oldString('description')) ?>"
                       required>
            </div>

            <div class="form__group">
                <label class="label" for="amount">Valor total</label>
                <input class="field"
                       id="amount"
                       name="amount"
                       type="text"
                       inputmode="decimal"
                       placeholder="12,34"
                       value="<?= e($oldString('amount')) ?>"
                       required>
            </div>

            <div class="form__group">
                <label class="label" for="payer_id">Quem pagou?</label>
                <select class="field" id="payer_id" name="payer_id" required>
                    <option value="">Selecione</option>
                    <?php foreach ($groupView->members as $memberView): ?>
                        <?php $member = $memberView->member; ?>
                        <option value="<?= e((string) $member->userId) ?>"
                            <?= $oldPayerId === (string) $member->userId ? 'selected' : '' ?>>
                            <?= e($memberView->userName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form__group">
                <label class="label" for="category_id">Categoria (opcional)</label>
                <select class="field" id="category_id" name="category_id">
                    <option value="">Sem categoria</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e((string) $category->getId()) ?>"
                            <?= $oldCategoryId === (string) $category->getId() ? 'selected' : '' ?>>
                            <?= e($category->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form__group">
                <label class="label" for="performed_at">Data da despesa</label>
                <input class="field"
                       id="performed_at"
                       name="performed_at"
                       type="date"
                       value="<?= e($oldString('performed_at', date('Y-m-d'))) ?>"
                       required>
            </div>

            <div class="form__group">
                <label class="label" for="due_date">Data de vencimento</label>
                <input class="field"
                       id="due_date"
                       name="due_date"
                       type="date"
                       value="<?= e($oldString('due_date', date('Y-m-d'))) ?>"
                       required>
            </div>

            <div class="form__group">
                <label class="label" for="split_mode">Divisão</label>
                <select class="field" id="split_mode" name="split_mode" required>
                    <option value="custom" <?= $oldSplitMode === 'custom' ? 'selected' : '' ?>>
                        Personalizada
                    </option>
                    <option value="equal" <?= $oldSplitMode === 'equal' ? 'selected' : '' ?>>
                        Igual
                    </option>
                </select>
            </div>

            <fieldset class="form__group">
                <legend>Participantes — divisão igual</legend>
                <?php foreach ($groupView->members as $memberView): ?>
                    <?php $member = $memberView->member; ?>
                    <label>
                        <input type="checkbox"
                               name="user_ids[]"
                               value="<?= e((string) $member->userId) ?>"
                            <?= in_array((string) $member->userId, $oldUserIds, true) ? 'checked' : '' ?>>
                        <?= e($memberView->userName) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <fieldset class="form__group">
                <legend>Valores por participante — divisão personalizada</legend>
                <p class="muted">Deixe em branco quem não participa.</p>

                <?php foreach ($groupView->members as $memberView): ?>
                    <?php
                    $member = $memberView->member;
                    $rawSplit = $oldSplits[$member->userId] ?? '';
                    $rawSplit = is_string($rawSplit) ? $rawSplit : '';
                    ?>
                    <label class="label" for="split_<?= e((string) $member->userId) ?>">
                        <?= e($memberView->userName) ?>
                    </label>
                    <input class="field"
                           id="split_<?= e((string) $member->userId) ?>"
                           name="splits[<?= e((string) $member->userId) ?>]"
                           type="text"
                           inputmode="decimal"
                           placeholder="0,00"
                           value="<?= e($rawSplit) ?>">
                <?php endforeach; ?>
            </fieldset>

            <button class="btn" type="submit">Registrar despesa</button>
        </form>
    </section>

    <section class="card">
        <h2>Histórico</h2>

        <?php if ($expenses === []): ?>
            <p class="muted">Nenhuma despesa registrada.</p>
        <?php else: ?>
            <?php foreach ($expenses as $expense): ?>
                <?php
                $expenseId = $expense->getId();
                $category = $expense->getCategoryId() === null
                    ? null
                    : ($categoryById[$expense->getCategoryId()] ?? null);
                ?>
                <article class="list-item">
                    <div>
                        <h3 class="list-item__title"><?= e($expense->getDescription()) ?></h3>
                        <p>
                            Total: <?= e($formatMoney($expense->getAmount())) ?>
                        </p>
                        <p class="muted">
                            Realizada em <?= e($expense->getPerformedAt()->format('d/m/Y')) ?>;
                            vence em <?= e($expense->getDueDate()->format('d/m/Y')) ?>
                            <?php if ($category !== null): ?>
                                · <?= e($category->getName()) ?>
                            <?php endif; ?>
                        </p>

                        <ul>
                            <?php foreach ($expense->getSplits() as $split): ?>
                                <li>
                                    Usuário <?= e((string) $split->getUserId()) ?>:
                                    <?= e($formatMoney($split->getAmountOwed())) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <?php if ($group->isAdmin($userId) && $expenseId !== null): ?>
                        <div class="category-actions">
                            <form method="post"
                                  action="<?= e(app_url('/groups/' . $group->getId() . '/expenses/' . $expenseId)) ?>">
                                <?= csrf_field() ?>
                                <label class="label">
                                    Descrição
                                    <input class="field"
                                           name="description"
                                           type="text"
                                           maxlength="255"
                                           value="<?= e($expense->getDescription()) ?>"
                                           required>
                                </label>

                                <label class="label">
                                    Categoria
                                    <select class="field" name="category_id">
                                        <option value="">Sem categoria</option>
                                        <?php foreach ($categories as $option): ?>
                                            <option value="<?= e((string) $option->getId()) ?>"
                                                <?= $expense->getCategoryId() === $option->getId() ? 'selected' : '' ?>>
                                                <?= e($option->getName()) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>

                                <button class="btn btn--sm" type="submit">Salvar</button>
                            </form>

                            <form method="post"
                                  action="<?= e(app_url('/groups/' . $group->getId() . '/expenses/' . $expenseId . '/delete')) ?>"
                                  onsubmit="return confirm('Excluir esta despesa?')">
                                <?= csrf_field() ?>
                                <button class="btn btn--sm btn--danger" type="submit">Excluir</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
