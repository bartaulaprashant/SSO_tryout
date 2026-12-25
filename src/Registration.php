<?php

declare(strict_types=1);

namespace App;

use App\Mail\EmailTemplates;
use App\Mail\Mailer;
use App\Repositories\UserRepository;
use PDOException;
use RuntimeException;
use Throwable;

final class Registration
{
    private const SESSION_KEY = 'pending_registration';

    public function __construct(
        private readonly UserRepository $users,
        private readonly Mailer $mailer,
        private readonly Otp $otp,
        private readonly EmailTemplates $templates
    ) {
    }

    /**
     * @return array{ok: bool, errors: array<string, array<int, string>>}
     */
    public function start(string $username, string $email, string $password, string $passwordConfirmation): array
    {
        $this->clear();
        $email = strtolower(trim($email));
        $username = trim($username);
        $code = $this->otp->generate();
        $otpHash = $this->otp->hash($code);

        $validator = new Validator([
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ]);

        $validator
            ->required('username', 'Username')
            ->length('username', 3, 30, 'Username')
            ->pattern('username', '/^[A-Za-z0-9_]+$/', 'Username may contain only letters, numbers, and underscores.')
            ->required('email', 'Email')
            ->email('email', 'Email')
            ->required('password', 'Password')
            ->length('password', 8, 200, 'Password')
            ->same('password_confirmation', 'password', 'Passwords do not match.');

        $errors = $validator->errors();
        if ($errors === [] && $this->users->usernameExists($username)) {
            $errors['username'][] = 'Username is already taken.';
        }
        if ($errors === [] && $this->users->emailExists($email)) {
            $errors['email'][] = 'Email is already registered.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        try {
            $message = $this->templates->registrationOtp($username, $code);
            $this->mailer->send($email, $username, $message['subject'], $message['html'], $message['text']);
        } catch (Throwable $e) {
            error_log('Registration OTP email failed: ' . $e->getMessage());

            return ['ok' => false, 'errors' => ['email' => ['Could not send verification email. Please try again.']]];
        }

        $_SESSION ??= [];
        $_SESSION[self::SESSION_KEY] = [
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'otp_hash' => $otpHash,
            'otp_expires_at' => $this->otp->expiresTimestamp(),
            'resend_after' => $this->otp->resendTimestamp(),
            'attempts' => 0,
            'shown' => false,
        ];

        return ['ok' => true, 'errors' => []];
    }

    /**
     * @return array{ok: bool, errors: array<string, array<int, string>>}
     */
    public function resend(): array
    {
        $pending = $this->pending();
        if ($pending === null) {
            return ['ok' => false, 'errors' => ['code' => ['Please start registration again.']]];
        }

        if (time() < (int) ($pending['resend_after'] ?? 0)) {
            return ['ok' => false, 'errors' => ['code' => ['Please wait before requesting another code.']]];
        }

        $code = $this->otp->generate();
        try {
            $message = $this->templates->registrationOtp((string) $pending['username'], $code);
            $this->mailer->send(
                (string) $pending['email'],
                (string) $pending['username'],
                $message['subject'],
                $message['html'],
                $message['text']
            );
        } catch (Throwable $e) {
            error_log('Registration resend email failed: ' . $e->getMessage());

            return ['ok' => false, 'errors' => ['code' => ['Could not send verification email. Please try again.']]];
        }

        $pending['otp_hash'] = $this->otp->hash($code);
        $pending['otp_expires_at'] = $this->otp->expiresTimestamp();
        $pending['resend_after'] = $this->otp->resendTimestamp();
        $pending['attempts'] = 0;
        $pending['shown'] = false;
        $_SESSION[self::SESSION_KEY] = $pending;

        return ['ok' => true, 'errors' => []];
    }

    /**
     * @return array{ok: bool, errors: array<string, array<int, string>>, user_id: int|null, restart: bool}
     */
    public function verify(string $code): array
    {
        $pending = $this->pending();
        if ($pending === null) {
            return $this->failure(['code' => ['Please start registration again.']], true);
        }

        if (time() > (int) ($pending['otp_expires_at'] ?? 0)) {
            return $this->failure(['code' => ['Verification code expired. Request a new code.']], false);
        }

        $attempts = (int) ($pending['attempts'] ?? 0);
        if ($attempts >= Otp::MAX_ATTEMPTS) {
            $this->clear();

            return $this->failure(['code' => ['Too many incorrect codes. Please start registration again.']], true);
        }

        if (!$this->otp->verify(trim($code), (string) ($pending['otp_hash'] ?? ''))) {
            $attempts++;
            if ($attempts >= Otp::MAX_ATTEMPTS) {
                $this->clear();

                return $this->failure(['code' => ['Too many incorrect codes. Please start registration again.']], true);
            }

            $pending['attempts'] = $attempts;
            $_SESSION[self::SESSION_KEY] = $pending;

            return $this->failure(['code' => ['Incorrect verification code.']], false);
        }

        try {
            $userId = $this->users->createVerified(
                (string) $pending['username'],
                (string) $pending['email'],
                (string) $pending['password_hash']
            );
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23505') {
                $this->clear();
                $message = str_contains($e->getMessage(), 'users_email_key')
                    ? 'Email is already registered. Please start registration again.'
                    : 'Username is already taken. Please start registration again.';

                return $this->failure(['email' => [$message]], true);
            }
            throw $e;
        }

        $this->clear();

        try {
            $message = $this->templates->welcome((string) $pending['username']);
            $this->mailer->send(
                (string) $pending['email'],
                (string) $pending['username'],
                $message['subject'],
                $message['html'],
                $message['text']
            );
        } catch (Throwable $e) {
            error_log('Welcome email failed: ' . $e->getMessage());
        }

        return ['ok' => true, 'errors' => [], 'user_id' => $userId, 'restart' => false];
    }

    public function hasPending(): bool
    {
        return $this->pending() !== null;
    }

    public function pendingEmail(): ?string
    {
        $pending = $this->pending();

        return $pending === null ? null : (string) ($pending['email'] ?? '');
    }

    public function wasShown(): bool
    {
        $pending = $this->pending();

        return $pending !== null && ($pending['shown'] ?? false) === true;
    }

    public function markShown(): void
    {
        $pending = $this->pending();
        if ($pending === null) {
            return;
        }

        $pending['shown'] = true;
        $_SESSION[self::SESSION_KEY] = $pending;
    }

    public function clear(): void
    {
        if (isset($_SESSION) && is_array($_SESSION)) {
            unset($_SESSION[self::SESSION_KEY]);
        }
    }

    /** @return array<string, mixed>|null */
    private function pending(): ?array
    {
        $pending = $_SESSION[self::SESSION_KEY] ?? null;

        return is_array($pending) ? $pending : null;
    }

    /**
     * @param array<string, array<int, string>> $errors
     * @return array{ok: bool, errors: array<string, array<int, string>>, user_id: int|null, restart: bool}
     */
    private function failure(array $errors, bool $restart): array
    {
        return ['ok' => false, 'errors' => $errors, 'user_id' => null, 'restart' => $restart];
    }
}
