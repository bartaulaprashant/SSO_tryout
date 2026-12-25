<?php

declare(strict_types=1);

use App\View;

$errors = $errors ?? [];
$email = $email ?? '';
?>
<section class="auth-panel" aria-labelledby="verify-title">
    <div class="auth-steps" aria-label="Registration progress">
        <span class="auth-steps__dots" aria-hidden="true"><span class="auth-steps__dot auth-steps__dot--done"></span><span class="auth-steps__dot auth-steps__dot--current"></span></span>
        <span>Step 2 of 2 · Verify email</span>
    </div>
    <div class="auth-panel__head">
        <span class="auth-eyebrow">Verify it's you</span>
        <h1 class="auth-title" id="verify-title">Enter your verification code</h1>
        <p class="auth-subtitle">We sent a 6-digit code to <strong><?= View::e($email) ?></strong>. It expires in 10 minutes.</p>
    </div>

    <?= View::partial('partials/form-errors', ['errors' => $errors]) ?>

    <form method="post" action="/register/verify" novalidate class="auth-panel__form">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">

        <div class="auth-field">
            <label for="code" class="auth-label">Verification code</label>
            <input type="text" class="form-control auth-input auth-input--otp" id="code" name="code"
                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required
                   autocomplete="one-time-code" placeholder="000000">
            <div class="auth-help">The code expires in 10 minutes.</div>
        </div>

        <button type="submit" class="auth-btn w-100">
            <i class="bi bi-patch-check me-2" aria-hidden="true"></i>Verify email
        </button>
    </form>

    <form method="post" action="/register/verify/resend" class="auth-resend">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">
        <button type="submit" class="auth-btn auth-btn--google w-100">
            <i class="bi bi-arrow-repeat me-2" aria-hidden="true"></i>Resend code
        </button>
    </form>

    <p class="auth-switch">
        <a href="/register">Start registration over</a>
    </p>

    <div class="auth-secure">
        <i class="bi bi-lock-fill" aria-hidden="true"></i>
        <span>Protected with 256-bit TLS encryption. Meridian Bank never asks for your PIN or full password by email or phone.</span>
    </div>
</section>
