<?php

declare(strict_types=1);

use App\View;

$errors = is_array($errors ?? null) ? $errors : [];
if ($errors === []) {
    return;
}
?>
<div class="app-alert app-alert--danger" role="alert">
    <i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i>
    <div>
        <ul>
            <?php foreach ($errors as $messages): ?>
                <?php foreach ((array) $messages as $message): ?>
                    <li><?= View::e($message) ?></li>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
