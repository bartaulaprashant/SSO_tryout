<?php

declare(strict_types=1);

use App\View;
?>
<?= View::partial('partials/error-state', [
    'status' => '404',
    'icon' => 'bi-compass',
    'message' => $message ?? 'Not Found',
]) ?>
