<?php

declare(strict_types=1);

use App\View;

$errors = $errors ?? [];
$old = $old ?? [];
?>
<section class="auth-clay-card" aria-labelledby="reset-title">
    <div class="auth-clay__head">
        <span class="clay-icon">
            <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
        </span>
        <div class="eyebrow auth-clay__eyebrow">Account recovery</div>
        <h1 class="auth-clay__title" id="reset-title">Reset password</h1>
        <p class="auth-clay__subtitle">Enter the code from your email and choose a new password.</p>
    </div>

    <?= View::partial('partials/form-errors', ['errors' => $errors]) ?>

    <form method="post" action="/reset-password" novalidate class="auth-clay__form">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">

        <div class="clay-field">
            <label for="email" class="clay-label">Email</label>
            <input type="email" class="form-control clay-input" id="email" name="email"
                   value="<?= View::e($old['email'] ?? '') ?>"
                   maxlength="255" required autocomplete="email" placeholder="you@example.com">
        </div>

        <div class="clay-field">
            <label for="code" class="clay-label">Verification code</label>
            <input type="text" class="form-control clay-input clay-input--otp" id="code" name="code"
                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required
                   autocomplete="one-time-code" placeholder="000000">
        </div>

        <div class="clay-field">
            <label for="password" class="clay-label">New password</label>
            <input type="password" class="form-control clay-input" id="password" name="password"
                   minlength="8" required autocomplete="new-password" placeholder="At least 8 characters">
        </div>

        <div class="clay-field">
            <label for="password_confirmation" class="clay-label">Confirm new password</label>
            <input type="password" class="form-control clay-input" id="password_confirmation"
                   name="password_confirmation" minlength="8" required autocomplete="new-password"
                   placeholder="Repeat your new password">
        </div>

        <button type="submit" class="clay-btn w-100">
            <i class="bi bi-shield-check me-2" aria-hidden="true"></i>Reset password
        </button>
    </form>

    <p class="auth-clay__switch">
        Need a new code? <a href="/forgot-password">Request another</a> ·
        <a href="/login">Back to log in</a>
    </p>
</section>
