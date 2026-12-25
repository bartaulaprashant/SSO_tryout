<?php

declare(strict_types=1);

use App\View;

$errors = $errors ?? [];
$old = $old ?? [];
$googleEnabled = $googleEnabled ?? false;
?>
<section class="auth-clay-card" aria-labelledby="login-title">
    <div class="auth-clay__head">
        <span class="clay-icon">
            <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
        </span>
        <div class="eyebrow auth-clay__eyebrow">Welcome back</div>
        <h1 class="auth-clay__title" id="login-title">Log in</h1>
        <p class="auth-clay__subtitle">Pick up where you left off.</p>
    </div>

    <?php if ($googleEnabled): ?>
        <div class="auth-clay__google">
            <form method="post" action="/auth/google">
                <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">
                <button type="submit" class="clay-btn clay-btn--google w-100">
                    <i class="bi bi-google me-2" aria-hidden="true"></i>Continue with Google
                </button>
            </form>
            <div class="auth-clay__divider" role="separator" aria-label="or"><span>or</span></div>
        </div>
    <?php endif; ?>

    <?= View::partial('partials/form-errors', ['errors' => $errors]) ?>

    <form method="post" action="/login" novalidate class="auth-clay__form">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">

        <div class="clay-field">
            <label for="username" class="clay-label">Username or email</label>
            <input type="text" class="form-control clay-input" id="username" name="username"
                   value="<?= View::e($old['username'] ?? '') ?>"
                   required autocomplete="username" placeholder="your_username or you@example.com">
        </div>

        <div class="clay-field">
            <label for="password" class="clay-label">Password</label>
            <input type="password" class="form-control clay-input" id="password" name="password"
                   required autocomplete="current-password" placeholder="Your password">
        </div>

        <p class="auth-clay__forgot">
            <a href="/forgot-password">Forgot password?</a>
        </p>

        <div class="form-check clay-check">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
            <label class="form-check-label" for="remember">Remember me for 30 days</label>
        </div>

        <button type="submit" class="clay-btn w-100">
            <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Log in
        </button>
    </form>

    <p class="auth-clay__switch">
        Need an account? <a href="/register">Register</a>
    </p>
</section>
