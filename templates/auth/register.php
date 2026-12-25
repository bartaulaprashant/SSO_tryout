<?php

declare(strict_types=1);

use App\View;

$errors = $errors ?? [];
$old = $old ?? [];
$googleEnabled = $googleEnabled ?? false;
?>
<section class="auth-panel" aria-labelledby="register-title">
    <div class="auth-steps" aria-label="Registration progress">
        <span class="auth-steps__dots" aria-hidden="true"><span class="auth-steps__dot auth-steps__dot--current"></span><span class="auth-steps__dot"></span></span>
        <span>Step 1 of 2 · Account</span>
    </div>
    <div class="auth-panel__head">
        <span class="auth-eyebrow">Open an account</span>
        <h1 class="auth-title" id="register-title">Open your account</h1>
        <p class="auth-subtitle">A few details and a verified email — that's all it takes.</p>
    </div>

    <?php if ($googleEnabled): ?>
        <div class="auth-google">
            <form method="post" action="/auth/google">
                <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">
                <button type="submit" class="auth-btn auth-btn--google w-100">
                    <i class="bi bi-google me-2" aria-hidden="true"></i>Continue with Google
                </button>
            </form>
            <div class="auth-divider" role="separator" aria-label="or"><span>or</span></div>
        </div>
    <?php endif; ?>

    <?= View::partial('partials/form-errors', ['errors' => $errors]) ?>

    <form method="post" action="/register" novalidate class="auth-panel__form">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">

        <div class="auth-field">
            <label for="username" class="auth-label">Username</label>
            <input type="text" class="form-control auth-input" id="username" name="username"
                   value="<?= View::e($old['username'] ?? '') ?>"
                   minlength="3" maxlength="30" required autocomplete="username"
                   placeholder="your_username">
            <div class="auth-help">3–30 characters: letters, numbers, underscores.</div>
        </div>

        <div class="auth-field">
            <label for="email" class="auth-label">Email</label>
            <input type="email" class="form-control auth-input" id="email" name="email"
                   value="<?= View::e($old['email'] ?? '') ?>"
                   maxlength="255" required autocomplete="email"
                   placeholder="you@example.com">
            <div class="auth-help">We will email a 6-digit code to verify it.</div>
        </div>

        <div class="auth-field">
            <label for="password" class="auth-label">Password</label>
            <input type="password" class="form-control auth-input" id="password" name="password"
                   minlength="8" required autocomplete="new-password" placeholder="At least 8 characters">
        </div>

        <div class="auth-field">
            <label for="password_confirmation" class="auth-label">Confirm password</label>
            <input type="password" class="form-control auth-input" id="password_confirmation"
                   name="password_confirmation" minlength="8" required autocomplete="new-password"
                   placeholder="Repeat your password">
        </div>

        <button type="submit" class="auth-btn w-100">
            <i class="bi bi-person-plus me-2" aria-hidden="true"></i>Create account
        </button>
    </form>

    <p class="auth-switch">
        Already have an account? <a href="/login">Sign in</a>
    </p>

    <div class="auth-secure">
        <i class="bi bi-lock-fill" aria-hidden="true"></i>
        <span>Protected with 256-bit TLS encryption. Meridian Bank never asks for your PIN or full password by email or phone.</span>
    </div>
</section>
