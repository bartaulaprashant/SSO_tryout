<?php

declare(strict_types=1);

use App\View;

$icon = is_string($icon ?? null) ? $icon : 'bi-journal';
$title = is_string($title ?? null) ? $title : '';
$message = is_string($message ?? null) ? $message : '';
$action = is_array($action ?? null) ? $action : null;
$allowed = ['primary', 'outline-primary', 'outline-secondary', 'outline-danger', 'link'];
$variant = is_array($action) ? (string) ($action['variant'] ?? 'primary') : 'primary';
if (!in_array($variant, $allowed, true)) {
    $variant = 'primary';
}
?>
<section class="empty-state">
    <span class="icon-tile icon-tile--lg icon-tile--maroon">
        <i class="bi <?= View::e($icon) ?>" aria-hidden="true"></i>
    </span>
    <h2 class="empty-state__title"><?= View::e($title) ?></h2>
    <p class="empty-state__message"><?= View::e($message) ?></p>
    <?php if (is_array($action) && is_string($action['href'] ?? null) && (string) ($action['label'] ?? '') !== ''): ?>
        <a class="btn btn-<?= View::e($variant) ?>" href="<?= View::e($action['href']) ?>">
            <?php if (is_string($action['icon'] ?? null)): ?>
                <i class="bi <?= View::e($action['icon']) ?> me-2" aria-hidden="true"></i>
            <?php endif; ?>
            <?= View::e($action['label']) ?>
        </a>
    <?php endif; ?>
</section>
