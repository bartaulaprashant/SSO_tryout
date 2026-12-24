<?php

declare(strict_types=1);

use App\View;
?>
<?= View::partial('partials/error-state', [
    'status' => '405',
    'icon' => 'bi-sign-stop',
    'message' => $message ?? 'Method Not Allowed',
]) ?>
