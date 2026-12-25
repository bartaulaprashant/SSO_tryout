<?php

declare(strict_types=1);

use App\View;

$errors = $errors ?? [];
$old = $old ?? [];
?>
<section class="auth-panel" aria-labelledby="reset-title">
    <div class="auth-steps" aria-label="Password recovery progress">
        <span class="auth-steps__dots" aria-hidden="true"><span class="auth-steps__dot auth-steps__dot--done"></span><span class="auth-steps__dot auth-steps__dot--current"></span></span>
        <span>Step 2 of 2 · New password</span>
    </div>
    <div class="auth-panel__head">
        <span class="auth-eyebrow">Account recovery</span>
        <h1 class="auth-title" id="reset-title">Choose a new password</h1>
        <p class="auth-subtitle">Enter the code from your email and set a new password.</p>
    </div>

    <?= View::partial('partials/form-errors', ['errors' => $errors]) ?>

    <form method="post" action="/reset-password" novalidate class="auth-panel__form">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">

        <div class="auth-field">
            <label for="email" class="auth-label">Email</label>
            <input type="email" class="form-control auth-input" id="email" name="email"
                   value="<?= View::e($old['email'] ?? '') ?>"
                   maxlength="255" required autocomplete="email" placeholder="you@example.com">
        </div>

        <div class="auth-field">
            <label for="code" class="auth-label">Verification code</label>
            <input type="text" class="form-control auth-input auth-input--otp" id="code" name="code"
                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required
                   autocomplete="one-time-code" placeholder="000000">
        </div>

        <div class="auth-field">
            <label for="password" class="auth-label">New password</label>
            <input type="password" class="form-control auth-input" id="password" name="password"
                   minlength="8" required autocomplete="new-password" placeholder="At least 8 characters">
        </div>

        <div class="auth-field">
            <label for="password_confirmation" class="auth-label">Confirm new password</label>
            <input type="password" class="form-control auth-input" id="password_confirmation"
                   name="password_confirmation" minlength="8" required autocomplete="new-password"
                   placeholder="Repeat your new password">
        </div>

        <button type="submit" class="auth-btn w-100">
            <i class="bi bi-shield-check me-2" aria-hidden="true"></i>Reset password
        </button>
    </form>

    <p class="auth-switch">
        Need a new code? <a href="/forgot-password">Request another</a> ·
        <a href="/login">Back to sign in</a>
    </p>

    <div class="auth-secure">
        <i class="bi bi-lock-fill" aria-hidden="true"></i>
        <span>Protected with 256-bit TLS encryption. Meridian Bank never asks for your PIN or full password by email or phone.</span>
    </div>
</section>
