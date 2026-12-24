<?php

declare(strict_types=1);

use App\View;
?>
<?= View::partial('partials/error-state', [
    'status' => '403',
    'icon' => 'bi-shield-lock',
    'message' => $message ?? 'Forbidden',
]) ?>
