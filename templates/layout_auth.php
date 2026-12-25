<?php

declare(strict_types=1);

use App\View;

$flash = is_array($flash ?? null) ? $flash : [];
$authShapeSlots = range(1, 24);
shuffle($authShapeSlots);
$authShapeSlots = array_slice($authShapeSlots, 0, 12);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::e($title ?? 'Secure access') ?> — Meridian Bank</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/css/app.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-shell">
        <aside class="auth-brand">
            <div class="auth-anim" aria-hidden="true">
                <span class="auth-string auth-string--a"></span>
                <span class="auth-string auth-string--b"></span>
                <span class="auth-string auth-string--c"></span>
            </div>
            <div class="auth-glass" aria-hidden="true"></div>
            <div class="auth-shapes" aria-hidden="true">
                <?php for ($i = 1; $i <= 12; $i++): ?>
                    <span class="auth-shape auth-shape--<?= $i ?> auth-slot--<?= (int) $authShapeSlots[$i - 1] ?>"></span>
                <?php endfor; ?>
            </div>
            <div class="auth-brand__content">
                <div class="auth-brand__lockup">
                    <span class="auth-brand__mark" aria-hidden="true">M</span>
                    <span class="auth-brand__wordmark">
                        <span class="auth-brand__name">MERIDIAN</span>
                        <span class="auth-brand__tag">PRIVATE BANKING</span>
                    </span>
                </div>
                <p class="auth-brand__headline">Banking,<br>quietly secure.</p>
                <p class="auth-brand__copy">Your accounts, protected with bank-grade encryption and verified sign-ins.</p>
                <ul class="auth-brand__chips" aria-label="Security features">
                    <li><i class="bi bi-shield-lock" aria-hidden="true"></i>256-bit encryption</li>
                    <li><i class="bi bi-key-fill" aria-hidden="true"></i>OTP verification</li>
                    <li><i class="bi bi-lock-fill" aria-hidden="true"></i>Private by design</li>
                </ul>
                <p class="auth-brand__legal">Meridian Bank, N.A. · Member FDIC · Equal Housing Lender</p>
            </div>
        </aside>
        <main class="auth-main">
            <div class="auth-main__inner">
                <?= View::partial('partials/flash', ['flash' => $flash]) ?>
                <?= $content ?>
            </div>
        </main>
    </div>
</body>
</html>
