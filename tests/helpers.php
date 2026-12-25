<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Mail\EmailTemplates;
use App\Mail\Mailer;
use App\Otp;
use App\Registration;
use App\Repositories\UserRepository;

final class FakeMailer implements Mailer
{
    /** @var array<int, array{to_email: string, to_name: string, subject: string, html: string, text: string}> */
    public array $sent = [];

    public ?Throwable $failWith = null;

    public function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody = ''
    ): void {
        if ($this->failWith !== null) {
            throw $this->failWith;
        }

        $this->sent[] = [
            'to_email' => $toEmail,
            'to_name' => $toName,
            'subject' => $subject,
            'html' => $htmlBody,
            'text' => $textBody,
        ];
    }

    public function last(): ?array
    {
        return $this->sent[count($this->sent) - 1] ?? null;
    }

    public function lastCode(): ?string
    {
        $last = $this->last();
        if ($last === null) {
            return null;
        }

        if (preg_match('/\b(\d{6})\b/', $last['text'], $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }
}

function createVerifiedTestUser(string $username, string $password = 'password123', ?string $email = null): int
{
    $email ??= strtolower($username) . '@example.test';

    return (new UserRepository(Database::pdo()))->createVerified(
        $username,
        $email,
        password_hash($password, PASSWORD_DEFAULT)
    );
}

function loginVerifiedTestUser(Auth $auth, string $username, string $password = 'password123'): int
{
    $id = createVerifiedTestUser($username, $password);
    assertTrue($auth->attempt($username, $password), 'test login failed for ' . $username);

    return $id;
}

function makeTestRegistration(?FakeMailer $mailer = null, ?UserRepository $users = null): Registration
{
    return new Registration(
        $users ?? new UserRepository(Database::pdo()),
        $mailer ?? new FakeMailer(),
        new Otp(),
        new EmailTemplates()
    );
}
