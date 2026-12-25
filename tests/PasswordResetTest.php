<?php

declare(strict_types=1);

use App\Auth;
use App\Controllers\PasswordResetController;
use App\Csrf;
use App\Database;
use App\HttpException;
use App\Mail\EmailTemplates;
use App\Otp;
use App\PasswordReset;
use App\Repositories\PasswordResetRepository;
use App\Repositories\RememberTokenRepository;
use App\Repositories\UserRepository;
use App\Request;
use App\View;

/** @return array{0: PasswordReset, 1: PasswordResetController, 2: FakeMailer, 3: Auth, 4: PasswordResetRepository, 5: RememberTokenRepository, 6: Csrf, 7: View, 8: PDO} */
function passwordResetTestEnv(): array
{
    $_SESSION = [];
    $_COOKIE = [];
    $pdo = Database::pdo();
    $users = new UserRepository($pdo);
    $resetOtps = new PasswordResetRepository($pdo);
    $rememberTokens = new RememberTokenRepository($pdo);
    $mailer = new FakeMailer();
    $otp = new Otp();
    $templates = new EmailTemplates();
    $reset = new PasswordReset($users, $resetOtps, $rememberTokens, $mailer, $otp, $templates);
    $auth = new Auth($users);
    $view = new View(BASE_PATH . '/templates');
    $csrf = new Csrf();
    $controller = new PasswordResetController($view, $reset, $auth, $csrf);

    return [$reset, $controller, $mailer, $auth, $resetOtps, $rememberTokens, $csrf, $view, $pdo];
}

test('password reset request emails otp and stores hashed row for eligible user', function (): void {
    [$reset, , $mailer, , $resetOtps] = passwordResetTestEnv();
    $userId = createVerifiedTestUser('pw_alice', 'password123', 'pw.alice@example.test');

    $reset->request(' PW.Alice@Example.Test ');

    assertSame(1, count($mailer->sent));
    assertSame('pw.alice@example.test', $mailer->sent[0]['to_email']);
    assertContains('Reset your Notes password', $mailer->sent[0]['subject']);
    $code = $mailer->lastCode();
    assertNotNull($code);
    assertSame(1, preg_match('/^\d{6}$/', $code));

    $row = $resetOtps->findByUserId($userId);
    assertNotNull($row);
    assertFalse($row['otp_hash'] === $code);
    assertTrue(password_verify($code, (string) $row['otp_hash']));
    assertSame(0, (int) $row['attempts']);
});

test('password reset request sends nothing for unknown or google-only accounts', function (): void {
    [$reset, , $mailer, , $resetOtps, , , , $pdo] = passwordResetTestEnv();
    $pdo->prepare(
        "INSERT INTO users (username, password_hash, email, google_sub, email_verified_at)
         VALUES ('pw_google', NULL, 'pw.google@example.test', 'sub-pw-google', now())"
    )->execute();
    $googleId = (int) $pdo->lastInsertId();
    $before = (int) $pdo->query('SELECT count(*) FROM password_reset_otps')->fetchColumn();

    $reset->request('unknown@example.test');
    $reset->request('pw.google@example.test');
    $reset->request('');

    assertSame([], $mailer->sent);
    $after = (int) $pdo->query('SELECT count(*) FROM password_reset_otps')->fetchColumn();
    assertSame($before, $after);
    assertNull($resetOtps->findByUserId($googleId));
});

test('password reset request respects cooldown and resends after it', function (): void {
    [$reset, , $mailer, , $resetOtps, , , , $pdo] = passwordResetTestEnv();
    $userId = createVerifiedTestUser('pw_cooldown', 'password123', 'pw.cooldown@example.test');

    $reset->request('pw.cooldown@example.test');
    assertSame(1, count($mailer->sent));
    $firstRow = $resetOtps->findByUserId($userId);
    assertNotNull($firstRow);

    $reset->request('pw.cooldown@example.test');
    assertSame(1, count($mailer->sent));

    $pdo->prepare("UPDATE password_reset_otps SET last_sent_at = now() - interval '61 seconds' WHERE user_id = :id")
        ->execute(['id' => $userId]);
    $reset->request('pw.cooldown@example.test');
    assertSame(2, count($mailer->sent));

    $secondRow = $resetOtps->findByUserId($userId);
    assertNotNull($secondRow);
    assertSame($firstRow['id'], $secondRow['id']);
    $code = (string) $mailer->lastCode();
    assertTrue(password_verify($code, (string) $secondRow['otp_hash']));
});

test('password reset request handles mailer failure without storing otp', function (): void {
    [$reset, , $mailer, , $resetOtps] = passwordResetTestEnv();
    $userId = createVerifiedTestUser('pw_mailfail', 'password123', 'pw.mailfail@example.test');
    $mailer->failWith = new RuntimeException('smtp down');

    $reset->request('pw.mailfail@example.test');

    assertNull($resetOtps->findByUserId($userId));
    assertSame([], $mailer->sent);
});

test('valid password reset updates password and invalidates sessions tokens and codes', function (): void {
    [$reset, , $mailer, $auth, $resetOtps, $rememberTokens] = passwordResetTestEnv();
    $userId = createVerifiedTestUser('pw_reset', 'old-password-1', 'pw.reset@example.test');
    $rememberTokens->create(
        $userId,
        'reset-sel-1',
        hash('sha256', 'reset-validator-1'),
        (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:sP')
    );
    assertTrue($auth->attempt('pw_reset', 'old-password-1'));
    assertTrue($auth->check());

    $reset->request('pw.reset@example.test');
    $code = (string) $mailer->lastCode();

    $result = $reset->reset('pw.reset@example.test', $code, 'new-password-2', 'new-password-2');

    assertTrue($result['ok'], 'reset failed: ' . json_encode($result['errors']));
    assertSame([], $result['errors']);

    $user = (new UserRepository(Database::pdo()))->findById($userId);
    assertNotNull($user);
    assertTrue(password_verify('new-password-2', (string) $user['password_hash']));
    assertFalse(password_verify('old-password-1', (string) $user['password_hash']));
    assertSame(2, (int) $user['session_version']);

    assertNull($resetOtps->findByUserId($userId));
    assertNull($rememberTokens->findBySelector('reset-sel-1'));

    assertFalse($auth->check(), 'existing session must be rejected after reset');
    assertNull($auth->user());

    assertFalse($auth->attempt('pw_reset', 'old-password-1'));
    assertTrue($auth->attempt('pw_reset', 'new-password-2'));
});

test('wrong reset otp increments attempts and deletes row at max attempts', function (): void {
    [$reset, , $mailer, , $resetOtps] = passwordResetTestEnv();
    $userId = createVerifiedTestUser('pw_wrong', 'password123', 'pw.wrong@example.test');
    $reset->request('pw.wrong@example.test');
    $code = (string) $mailer->lastCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    for ($i = 1; $i <= 4; $i++) {
        $result = $reset->reset('pw.wrong@example.test', $wrong, 'new-password-2', 'new-password-2');
        assertFalse($result['ok']);
        assertContains('Invalid or expired verification code.', $result['errors']['code'][0]);
        $row = $resetOtps->findByUserId($userId);
        assertNotNull($row);
        assertSame($i, (int) $row['attempts']);
    }

    $fifth = $reset->reset('pw.wrong@example.test', $wrong, 'new-password-2', 'new-password-2');
    assertFalse($fifth['ok']);
    assertNull($resetOtps->findByUserId($userId));

    $after = $reset->reset('pw.wrong@example.test', $code, 'new-password-2', 'new-password-2');
    assertFalse($after['ok']);
    assertTrue(password_verify('password123', (string) (new UserRepository(Database::pdo()))->findById($userId)['password_hash']));
});

test('expired reset otp deletes row and is rejected', function (): void {
    [$reset, , $mailer, , $resetOtps, , , , $pdo] = passwordResetTestEnv();
    $userId = createVerifiedTestUser('pw_expired', 'password123', 'pw.expired@example.test');
    $reset->request('pw.expired@example.test');
    $code = (string) $mailer->lastCode();
    $pdo->prepare("UPDATE password_reset_otps SET expires_at = now() - interval '1 minute' WHERE user_id = :id")
        ->execute(['id' => $userId]);

    $result = $reset->reset('pw.expired@example.test', $code, 'new-password-2', 'new-password-2');

    assertFalse($result['ok']);
    assertNull($resetOtps->findByUserId($userId));
});

test('reset validation rejects bad email, code format, short password, and mismatch', function (): void {
    [$reset] = passwordResetTestEnv();

    $invalid = [
        ['not-an-email', '123456', 'new-password-2', 'new-password-2', 'email'],
        ['pw_validation@example.test', '', 'new-password-2', 'new-password-2', 'code'],
        ['pw_validation@example.test', 'abc', 'new-password-2', 'new-password-2', 'code'],
        ['pw_validation@example.test', '123456', 'short', 'short', 'password'],
        ['pw_validation@example.test', '123456', 'new-password-2', 'different-2', 'password_confirmation'],
    ];

    foreach ($invalid as [$email, $code, $password, $confirmation, $field]) {
        $result = $reset->reset($email, $code, $password, $confirmation);
        assertFalse($result['ok']);
        assertTrue(isset($result['errors'][$field]), 'Missing error for ' . $field);
    }

    $missing = $reset->reset('pw_validation@example.test', '123456', 'new-password-2', 'new-password-2');
    assertFalse($missing['ok']);
    assertContains('Invalid or expired verification code.', $missing['errors']['code'][0]);
});

test('forgot password page renders clay form with csrf and no navigation', function (): void {
    [, $controller, , , , , , $view] = passwordResetTestEnv();

    $response = $controller->showForgot(new Request('GET', '/forgot-password', ['email' => 'prefill@example.test']));
    assertSame(200, $response->getStatus());
    $body = $response->getBody();
    assertContains('class="auth-clay-card"', $body);
    assertContains('action="/forgot-password"', $body);
    assertContains('name="_csrf"', $body);
    assertContains('name="email"', $body);
    assertContains('prefill@example.test', $body);
    assertContains('class="clay-btn', $body);
    assertFalse(str_contains($body, 'public-nav'));
    assertFalse(str_contains($body, 'app-sidebar'));
    assertFalse(str_contains($body, '<nav'));
    assertTrue(substr_count($body, 'class="auth-shape ') === 12);
    assertContains('class="auth-string auth-string--a"', $body);

    $resetPage = $controller->showReset(new Request('GET', '/reset-password', ['email' => 'reset@example.test']));
    assertSame(200, $resetPage->getStatus());
    $resetBody = $resetPage->getBody();
    assertContains('class="auth-clay-card"', $resetBody);
    assertContains('action="/reset-password"', $resetBody);
    assertContains('name="code"', $resetBody);
    assertContains('name="password_confirmation"', $resetBody);
    assertContains('reset@example.test', $resetBody);
    assertFalse(str_contains($resetBody, 'public-nav'));
});

test('forgot password controller is generic, validates email, and requires csrf', function (): void {
    [, $controller, $mailer, , , , $csrf] = passwordResetTestEnv();
    createVerifiedTestUser('pw_ctrl', 'password123', 'pw.ctrl@example.test');

    foreach (['forgot', 'reset'] as $method) {
        $e = assertThrows(
            fn () => $controller->{$method}(formRequest('/forgot-password', ['email' => 'pw.ctrl@example.test'])),
            HttpException::class
        );
        assertSame(403, $e->status, $method);
    }

    $invalid = $controller->forgot(formRequest('/forgot-password', [
        '_csrf' => $csrf->token(),
        'email' => 'not-an-email',
    ]));
    assertSame(422, $invalid->getStatus());
    assertContains('Email must be a valid email address.', $invalid->getBody());
    assertSame([], $mailer->sent);

    $unknown = $controller->forgot(formRequest('/forgot-password', [
        '_csrf' => $csrf->token(),
        'email' => 'unknown@example.test',
    ]));
    assertSame(302, $unknown->getStatus());
    assertSame('/reset-password?email=unknown%40example.test', $unknown->getHeader('Location'));
    assertSame([], $mailer->sent);
    $flash = App\Flash::pull();
    assertTrue(isset($flash['info'][0]));
    assertContains('If that email is registered', $flash['info'][0]);

    $known = $controller->forgot(formRequest('/forgot-password', [
        '_csrf' => $csrf->token(),
        'email' => 'PW.CTRL@EXAMPLE.TEST',
    ]));
    assertSame(302, $known->getStatus());
    assertSame('/reset-password?email=pw.ctrl%40example.test', $known->getHeader('Location'));
    assertSame(1, count($mailer->sent));
    $flash = App\Flash::pull();
    assertTrue(isset($flash['info'][0]));
});

test('reset password controller renders 422 on bad code and logs out on success', function (): void {
    [, $controller, $mailer, $auth, $resetOtps, , $csrf] = passwordResetTestEnv();
    $userId = createVerifiedTestUser('pw_ctrlreset', 'password123', 'pw.ctrlreset@example.test');
    assertTrue($auth->attempt('pw_ctrlreset', 'password123'));

    $forgot = $controller->forgot(formRequest('/forgot-password', [
        '_csrf' => $csrf->token(),
        'email' => 'pw.ctrlreset@example.test',
    ]));
    assertSame(302, $forgot->getStatus());
    $code = (string) $mailer->lastCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    $bad = $controller->reset(formRequest('/reset-password', [
        '_csrf' => $csrf->token(),
        'email' => 'pw.ctrlreset@example.test',
        'code' => $wrong,
        'password' => 'new-password-2',
        'password_confirmation' => 'new-password-2',
    ]));
    assertSame(422, $bad->getStatus());
    assertContains('Invalid or expired verification code.', $bad->getBody());
    assertNotNull($resetOtps->findByUserId($userId));
    assertTrue($auth->check(), 'failed reset must leave session intact');

    $ok = $controller->reset(formRequest('/reset-password', [
        '_csrf' => $csrf->token(),
        'email' => 'PW.CTRLRESET@EXAMPLE.TEST',
        'code' => $code,
        'password' => 'new-password-2',
        'password_confirmation' => 'new-password-2',
    ]));
    assertSame(302, $ok->getStatus());
    assertSame('/login', $ok->getHeader('Location'));
    assertFalse($auth->check());
    assertNull($resetOtps->findByUserId($userId));
    $flash = App\Flash::pull();
    assertTrue(isset($flash['success'][0]));
    assertContains('Password reset', $flash['success'][0]);
    assertTrue(password_verify('new-password-2', (string) (new UserRepository(Database::pdo()))->findById($userId)['password_hash']));
});
