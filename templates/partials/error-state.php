<?php

declare(strict_types=1);

use App\View;

$status = (string) ($status ?? '');
$icon = is_string($icon ?? null) ? $icon : 'bi-exclamation-octagon';
$message = is_string($message ?? null) ? $message : '';
?>
<section class="error-state">
    <span class="icon-tile icon-tile--lg icon-tile--maroon">
        <i class="bi <?= View::e($icon) ?>" aria-hidden="true"></i>
    </span>
    <p class="error-state__code"><?= View::e($status) ?></p>
    <p class="error-state__message"><?= View::e($message) ?></p>
    <a class="btn btn-primary" href="/">
        <i class="bi bi-house-door me-2" aria-hidden="true"></i>Back to home
    </a>
</section>
