<?php

declare(strict_types=1);

use App\View;

$errors = $errors ?? [];
$old = $old ?? [];
?>
<section class="auth-clay-card" aria-labelledby="forgot-title">
    <div class="auth-clay__head">
        <span class="clay-icon">
            <i class="bi bi-key-fill" aria-hidden="true"></i>
        </span>
        <div class="eyebrow auth-clay__eyebrow">Account recovery</div>
        <h1 class="auth-clay__title" id="forgot-title">Forgot password</h1>
        <p class="auth-clay__subtitle">We will email you a 6-digit code to reset your password.</p>
    </div>

    <?= View::partial('partials/form-errors', ['errors' => $errors]) ?>

    <form method="post" action="/forgot-password" novalidate class="auth-clay__form">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">

        <div class="clay-field">
            <label for="email" class="clay-label">Email</label>
            <input type="email" class="form-control clay-input" id="email" name="email"
                   value="<?= View::e($old['email'] ?? '') ?>"
                   maxlength="255" required autocomplete="email" placeholder="you@example.com">
        </div>

        <button type="submit" class="clay-btn w-100">
            <i class="bi bi-envelope-arrow-up me-2" aria-hidden="true"></i>Send reset code
        </button>
    </form>

    <p class="auth-clay__switch">
        Remembered it? <a href="/login">Back to log in</a>
    </p>
</section>
