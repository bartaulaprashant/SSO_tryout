<?php

declare(strict_types=1);

use App\View;

$eyebrow = is_string($eyebrow ?? null) ? $eyebrow : '';
$title = is_string($title ?? null) ? $title : '';
$subtitle = is_string($subtitle ?? null) ? $subtitle : '';
$actions = is_array($actions ?? null) ? $actions : [];
$seenVariants = ['primary', 'outline-primary', 'outline-secondary', 'outline-danger', 'link'];
?>
<header class="page-header">
    <div class="page-header__main">
        <?php if ($eyebrow !== ''): ?>
            <div class="eyebrow"><?= View::e($eyebrow) ?></div>
        <?php endif; ?>
        <h1 class="app-page-title page-header__title"><?= View::e($title) ?></h1>
        <?php if ($subtitle !== ''): ?>
            <p class="page-header__subtitle"><?= View::e($subtitle) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($actions !== []): ?>
        <div class="page-actions">
            <?php foreach ($actions as $action): ?>
                <?php
                if (!is_array($action)) {
                    continue;
                }
                $label = (string) ($action['label'] ?? '');
                if ($label === '') {
                    continue;
                }
                $variant = (string) ($action['variant'] ?? 'outline-secondary');
                if (!in_array($variant, $seenVariants, true)) {
                    $variant = 'outline-secondary';
                }
                $icon = is_string($action['icon'] ?? null) ? $action['icon'] : '';
                $method = strtolower((string) ($action['method'] ?? ''));
                $isForm = $method === 'post' && is_string($action['action'] ?? null);
                ?>
                <?php if ($isForm): ?>
                    <form method="post" action="<?= View::e($action['action']) ?>" class="d-inline"
                        <?php if (isset($action['confirm']) && is_string($action['confirm'])): ?>
                            onsubmit="return confirm(<?= View::e(json_encode($action['confirm'], JSON_HEX_APOS | JSON_HEX_QUOT)) ?>)"
                        <?php endif; ?>>
                        <input type="hidden" name="_csrf" value="<?= View::e($action['csrfToken'] ?? $csrfToken ?? '') ?>">
                        <button type="submit" class="btn btn-<?= View::e($variant) ?>">
                            <?php if ($icon !== ''): ?><i class="bi <?= View::e($icon) ?> me-2" aria-hidden="true"></i><?php endif; ?><?= View::e($label) ?>
                        </button>
                    </form>
                <?php elseif (is_string($action['href'] ?? null)): ?>
                    <a class="btn btn-<?= View::e($variant) ?>" href="<?= View::e($action['href']) ?>">
                        <?php if ($icon !== ''): ?><i class="bi <?= View::e($icon) ?> me-2" aria-hidden="true"></i><?php endif; ?><?= View::e($label) ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</header>
