<?php

declare(strict_types=1);

use App\View;
?>
<?= View::partial('partials/error-state', [
    'status' => '500',
    'icon' => 'bi-exclamation-octagon',
    'message' => $message ?? 'Internal Server Error',
]) ?>
