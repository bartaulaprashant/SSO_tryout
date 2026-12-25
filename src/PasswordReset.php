<?php

declare(strict_types=1);

namespace App;

use App\Mail\EmailTemplates;
use App\Mail\Mailer;
use App\Repositories\PasswordResetRepository;
use App\Repositories\RememberTokenRepository;
use App\Repositories\UserRepository;
use Throwable;

final class PasswordReset
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordResetRepository $resetOtps,
        private readonly RememberTokenRepository $rememberTokens,
        private readonly Mailer $mailer,
        private readonly Otp $otp,
        private readonly EmailTemplates $templates
    ) {
    }

    public function request(string $email): void
    {
        $email = strtolower(trim($email));
        if ($email === '') {
            return;
        }

        $user = $this->users->findByEmail($email);
        if ($user === null) {
            return;
        }
        $passwordHash = $user['password_hash'] ?? null;
        if (!is_string($passwordHash) || $passwordHash === '') {
            return;
        }

        $userId = (int) $user['id'];
        $existing = $this->resetOtps->findByUserId($userId);
        if ($existing !== null) {
            $lastSent = strtotime((string) $existing['last_sent_at']);
            if ($lastSent !== false && $lastSent + Otp::RESEND_COOLDOWN_SECONDS > time()) {
                return;
            }
        }

        $code = $this->otp->generate();
        try {
            $message = $this->templates->passwordResetOtp((string) $user['username'], $code);
            $this->mailer->send($email, (string) $user['username'], $message['subject'], $message['html'], $message['text']);
        } catch (Throwable $e) {
            error_log('Password reset email failed: ' . $e->getMessage());

            return;
        }

        $this->resetOtps->replace($userId, $this->otp->hash($code), $this->otp->expiresAt());
    }

    /**
     * @return array{ok: bool, errors: array<string, array<int, string>>}
     */
    public function reset(string $email, string $code, string $password, string $passwordConfirmation): array
    {
        $email = strtolower(trim($email));
        $code = trim($code);

        $validator = new Validator([
            'email' => $email,
            'code' => $code,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ]);

        $validator
            ->required('email', 'Email')
            ->email('email', 'Email')
            ->required('code', 'Verification code')
            ->pattern('code', '/^\d{6}$/', 'Verification code must be 6 digits.')
            ->required('password', 'Password')
            ->length('password', 8, 200, 'Password')
            ->same('password_confirmation', 'password', 'Passwords do not match.');

        $errors = $validator->errors();
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $invalid = ['ok' => false, 'errors' => ['code' => ['Invalid or expired verification code.']]];

        $user = $this->users->findByEmail($email);
        if ($user === null) {
            return $invalid;
        }
        $passwordHash = $user['password_hash'] ?? null;
        if (!is_string($passwordHash) || $passwordHash === '') {
            return $invalid;
        }

        $userId = (int) $user['id'];
        $row = $this->resetOtps->findByUserId($userId);
        if ($row === null) {
            return $invalid;
        }

        $expiresAt = strtotime((string) $row['expires_at']);
        if ($expiresAt === false || $expiresAt <= time()) {
            $this->resetOtps->deleteByUserId($userId);

            return $invalid;
        }

        if ((int) $row['attempts'] >= Otp::MAX_ATTEMPTS) {
            $this->resetOtps->deleteByUserId($userId);

            return $invalid;
        }

        if (!$this->otp->verify($code, (string) $row['otp_hash'])) {
            $attempts = $this->resetOtps->incrementAttempts((int) $row['id']);
            if ($attempts >= Otp::MAX_ATTEMPTS) {
                $this->resetOtps->deleteByUserId($userId);
            }

            return $invalid;
        }

        $this->users->updatePasswordAndBumpSessionVersion($userId, password_hash($password, PASSWORD_DEFAULT));
        $this->resetOtps->deleteByUserId($userId);
        $this->rememberTokens->deleteByUserId($userId);

        return ['ok' => true, 'errors' => []];
    }
}
