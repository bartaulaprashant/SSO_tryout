<?php

declare(strict_types=1);

use App\View;

$errors = $errors ?? [];
$email = $email ?? '';
?>
<section class="auth-clay-card" aria-labelledby="verify-title">
    <div class="auth-clay__head">
        <span class="clay-icon">
            <i class="bi bi-envelope-check-fill" aria-hidden="true"></i>
        </span>
        <div class="eyebrow auth-clay__eyebrow">One more step</div>
        <h1 class="auth-clay__title" id="verify-title">Verify your email</h1>
        <p class="auth-clay__subtitle">
            Enter the 6-digit code we sent to <strong><?= View::e($email) ?></strong>.
        </p>
    </div>

    <?= View::partial('partials/form-errors', ['errors' => $errors]) ?>

    <form method="post" action="/register/verify" novalidate class="auth-clay__form">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">

        <div class="clay-field">
            <label for="code" class="clay-label">Verification code</label>
            <input type="text" class="form-control clay-input clay-input--otp" id="code" name="code"
                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required
                   autocomplete="one-time-code" placeholder="000000">
            <div class="form-text clay-help">The code expires in 10 minutes.</div>
        </div>

        <button type="submit" class="clay-btn w-100">
            <i class="bi bi-patch-check me-2" aria-hidden="true"></i>Verify email
        </button>
    </form>

    <form method="post" action="/register/verify/resend" class="auth-clay__resend">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">
        <button type="submit" class="clay-btn clay-btn--google w-100">
            <i class="bi bi-arrow-repeat me-2" aria-hidden="true"></i>Resend code
        </button>
    </form>

    <p class="auth-clay__switch">
        <a href="/register">Start registration over</a>
    </p>
</section>
