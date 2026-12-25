<?php

declare(strict_types=1);

use App\View;

$errors = $errors ?? [];
$old = $old ?? [];
?>
<section class="auth-panel" aria-labelledby="forgot-title">
    <div class="auth-steps" aria-label="Password recovery progress">
        <span class="auth-steps__dots" aria-hidden="true"><span class="auth-steps__dot auth-steps__dot--current"></span><span class="auth-steps__dot"></span></span>
        <span>Step 1 of 2 · Request code</span>
    </div>
    <div class="auth-panel__head">
        <span class="auth-eyebrow">Account recovery</span>
        <h1 class="auth-title" id="forgot-title">Reset your password</h1>
        <p class="auth-subtitle">Enter your account email and we'll send a 6-digit code.</p>
    </div>

    <?= View::partial('partials/form-errors', ['errors' => $errors]) ?>

    <form method="post" action="/forgot-password" novalidate class="auth-panel__form">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">

        <div class="auth-field">
            <label for="email" class="auth-label">Email</label>
            <input type="email" class="form-control auth-input" id="email" name="email"
                   value="<?= View::e($old['email'] ?? '') ?>"
                   maxlength="255" required autocomplete="email" placeholder="you@example.com">
        </div>

        <button type="submit" class="auth-btn w-100">
            <i class="bi bi-envelope-arrow-up me-2" aria-hidden="true"></i>Send reset code
        </button>
    </form>

    <p class="auth-switch">
        Remembered it? <a href="/login">Back to sign in</a>
    </p>

    <div class="auth-secure">
        <i class="bi bi-lock-fill" aria-hidden="true"></i>
        <span>Protected with 256-bit TLS encryption. Meridian Bank never asks for your PIN or full password by email or phone.</span>
    </div>
</section>
