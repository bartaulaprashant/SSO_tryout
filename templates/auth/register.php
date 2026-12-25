<?php

declare(strict_types=1);

use App\View;

$errors = $errors ?? [];
$old = $old ?? [];
$googleEnabled = $googleEnabled ?? false;
?>
<section class="auth-clay-card" aria-labelledby="register-title">
    <div class="auth-clay__head">
        <span class="clay-icon">
            <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
        </span>
        <div class="eyebrow auth-clay__eyebrow">Join Notes</div>
        <h1 class="auth-clay__title" id="register-title">Create account</h1>
        <p class="auth-clay__subtitle">Start keeping your notes in one private place.</p>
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

    <form method="post" action="/register" novalidate class="auth-clay__form">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">

        <div class="clay-field">
            <label for="username" class="clay-label">Username</label>
            <input type="text" class="form-control clay-input" id="username" name="username"
                   value="<?= View::e($old['username'] ?? '') ?>"
                   minlength="3" maxlength="30" required autocomplete="username"
                   placeholder="your_username">
            <div class="form-text clay-help">3–30 characters: letters, numbers, underscores.</div>
        </div>

        <div class="clay-field">
            <label for="email" class="clay-label">Email</label>
            <input type="email" class="form-control clay-input" id="email" name="email"
                   value="<?= View::e($old['email'] ?? '') ?>"
                   maxlength="255" required autocomplete="email"
                   placeholder="you@example.com">
            <div class="form-text clay-help">We will email a 6-digit code to verify it.</div>
        </div>

        <div class="clay-field">
            <label for="password" class="clay-label">Password</label>
            <input type="password" class="form-control clay-input" id="password" name="password"
                   minlength="8" required autocomplete="new-password" placeholder="At least 8 characters">
        </div>

        <div class="clay-field">
            <label for="password_confirmation" class="clay-label">Confirm password</label>
            <input type="password" class="form-control clay-input" id="password_confirmation"
                   name="password_confirmation" minlength="8" required autocomplete="new-password"
                   placeholder="Repeat your password">
        </div>

        <button type="submit" class="clay-btn w-100">
            <i class="bi bi-person-plus me-2" aria-hidden="true"></i>Register
        </button>
    </form>

    <p class="auth-clay__switch">
        Already have an account? <a href="/login">Log in</a>
    </p>
</section>
