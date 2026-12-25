<?php

declare(strict_types=1);

use App\View;

$errors = $errors ?? [];
$old = $old ?? [];
$googleEnabled = $googleEnabled ?? false;
?>
<section class="auth-panel" aria-labelledby="login-title">
    <div class="auth-panel__head">
        <span class="auth-eyebrow">Secure access</span>
        <h1 class="auth-title" id="login-title">Welcome back</h1>
        <p class="auth-subtitle">Sign in to access your accounts.</p>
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

    <form method="post" action="/login" novalidate class="auth-panel__form">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">

        <div class="auth-field">
            <label for="username" class="auth-label">Username or email</label>
            <input type="text" class="form-control auth-input" id="username" name="username"
                   value="<?= View::e($old['username'] ?? '') ?>"
                   required autocomplete="username" placeholder="your_username or you@example.com">
        </div>

        <div class="auth-field">
            <label for="password" class="auth-label">Password</label>
            <input type="password" class="form-control auth-input" id="password" name="password"
                   required autocomplete="current-password" placeholder="Your password">
        </div>

        <p class="auth-forgot">
            <a href="/forgot-password">Forgot password?</a>
        </p>

        <div class="auth-check">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
            <label class="form-check-label" for="remember">Remember me for 30 days</label>
        </div>

        <button type="submit" class="auth-btn w-100">
            <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Sign in securely
        </button>
    </form>

    <p class="auth-switch">
        Need an account? <a href="/register">Open one</a>
    </p>

    <div class="auth-secure">
        <i class="bi bi-lock-fill" aria-hidden="true"></i>
        <span>Protected with 256-bit TLS encryption. Meridian Bank never asks for your PIN or full password by email or phone.</span>
    </div>
</section>
