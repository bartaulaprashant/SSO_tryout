<?php

declare(strict_types=1);

use App\View;

$flash = is_array($flash ?? null) ? $flash : [];
$iconMap = [
    'success' => 'bi-check-circle-fill',
    'warning' => 'bi-exclamation-triangle-fill',
    'danger' => 'bi-exclamation-octagon-fill',
    'error' => 'bi-exclamation-octagon-fill',
];
$allowed = ['success', 'danger', 'warning', 'info'];
?>
<?php foreach ($flash as $type => $messages): ?>
    <?php
    $rawType = is_string($type) ? $type : 'info';
    $variant = $rawType === 'error' ? 'danger' : $rawType;
    if (!in_array($variant, $allowed, true)) {
        $variant = 'info';
    }
    $icon = $iconMap[$rawType] ?? 'bi-info-circle-fill';
    ?>
    <?php foreach ((array) $messages as $message): ?>
        <div class="app-alert app-alert--<?= View::e($variant) ?>" role="alert">
            <i class="bi <?= View::e($icon) ?>" aria-hidden="true"></i>
            <div><?= View::e($message) ?></div>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>
