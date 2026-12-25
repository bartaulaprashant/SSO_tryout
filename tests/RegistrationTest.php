<?php

declare(strict_types=1);

use App\Controllers\RegistrationController;
use App\Csrf;
use App\Database;
use App\HttpException;
use App\Mail\EmailTemplates;
use App\Otp;
use App\Registration;
use App\Repositories\UserRepository;
use App\Request;
use App\View;

/** @return array{0: Registration, 1: UserRepository, 2: FakeMailer, 3: Otp, 4: RegistrationController, 5: Csrf, 6: View, 7: PDO} */
function registrationTestEnv(): array
{
    $_SESSION = [];
    $_COOKIE = [];
    $pdo = Database::pdo();
    $users = new UserRepository($pdo);
    $mailer = new FakeMailer();
    $otp = new Otp();
    $registration = new Registration($users, $mailer, $otp, new EmailTemplates());
    $view = new View(BASE_PATH . '/templates');
    $csrf = new Csrf();
    $controller = new RegistrationController($view, $registration, $csrf);

    return [$registration, $users, $mailer, $otp, $controller, $csrf, $view, $pdo];
}

test('registration start stores pending session state only and sends otp email', function (): void {
    [$registration, $users, $mailer] = registrationTestEnv();

    $result = $registration->start('reg_alice', ' Reg.Alice@Example.Test ', 'password123', 'password123');

    assertTrue($result['ok'], 'start failed: ' . json_encode($result['errors']));
    assertSame([], $result['errors']);

    $pending = $_SESSION['pending_registration'] ?? null;
    assertTrue(is_array($pending));
    assertSame('reg_alice', $pending['username']);
    assertSame('reg.alice@example.test', $pending['email']);
    assertFalse($pending['password_hash'] === 'password123');
    assertTrue(password_verify('password123', (string) $pending['password_hash']));
    assertSame(false, $pending['shown']);
    assertSame(0, $pending['attempts']);

    $code = $mailer->lastCode();
    assertNotNull($code);
    assertSame(1, preg_match('/^\d{6}$/', $code));
    assertFalse(($pending['otp_hash'] ?? '') === $code);
    assertTrue(password_verify($code, (string) $pending['otp_hash']));

    assertNull($users->findByUsername('reg_alice'));
    assertNull($users->findByEmail('reg.alice@example.test'));
    assertSame(1, count($mailer->sent));
    assertSame('reg.alice@example.test', $mailer->sent[0]['to_email']);
    assertSame('reg_alice', $mailer->sent[0]['to_name']);
    assertContains('verification code', strtolower($mailer->sent[0]['subject']));
});

test('registration start rejects invalid input without sending mail or storing state', function (): void {
    [$registration, $users, $mailer] = registrationTestEnv();

    $cases = [
        ['ab', 'valid@example.test', 'password123', 'password123', 'username'],
        ['bad name', 'valid@example.test', 'password123', 'password123', 'username'],
        ['reg_valid', '', 'password123', 'password123', 'email'],
        ['reg_valid', 'not-an-email', 'password123', 'password123', 'email'],
        ['reg_valid', str_repeat('a', 250) . '@example.test', 'password123', 'password123', 'email'],
        ['reg_valid', 'valid@example.test', 'short', 'short', 'password'],
        ['reg_valid', 'valid@example.test', 'password123', 'different123', 'password_confirmation'],
    ];

    foreach ($cases as [$username, $email, $password, $confirmation, $field]) {
        $_SESSION = [];
        $result = $registration->start($username, $email, $password, $confirmation);
        assertFalse($result['ok'], 'Expected failure for field ' . $field);
        assertTrue(isset($result['errors'][$field]), 'Missing error for ' . $field . ': ' . json_encode($result['errors']));
        assertFalse(isset($_SESSION['pending_registration']));
    }

    assertSame([], $mailer->sent);
    assertNull($users->findByUsername('reg_valid'));
});

test('registration start rejects duplicate username and duplicate email', function (): void {
    [$registration, , $mailer] = registrationTestEnv();
    createVerifiedTestUser('reg_dupname', 'password123', 'reg_dupname@example.test');

    $byName = $registration->start('reg_dupname', 'fresh@example.test', 'password123', 'password123');
    assertFalse($byName['ok']);
    assertTrue(isset($byName['errors']['username']));
    assertContains('already taken', $byName['errors']['username'][0]);

    $byEmail = $registration->start('reg_dupemail', 'REG_DUPNAME@example.test', 'password123', 'password123');
    assertFalse($byEmail['ok']);
    assertTrue(isset($byEmail['errors']['email']));
    assertContains('already registered', $byEmail['errors']['email'][0]);

    assertSame([], $mailer->sent);
    assertFalse(isset($_SESSION['pending_registration']));
});

test('registration start leaves no pending state or user when mailer fails', function (): void {
    [$registration, $users, $mailer] = registrationTestEnv();
    $mailer->failWith = new RuntimeException('smtp down');

    $result = $registration->start('reg_mailfail', 'reg.mailfail@example.test', 'password123', 'password123');

    assertFalse($result['ok']);
    assertTrue(isset($result['errors']['email']));
    assertContains('Could not send verification email', $result['errors']['email'][0]);
    assertFalse(isset($_SESSION['pending_registration']));
    assertNull($users->findByUsername('reg_mailfail'));
    assertSame([], $mailer->sent);
});

test('wrong otp increments attempts and clears pending at max attempts', function (): void {
    [$registration, $users, $mailer] = registrationTestEnv();
    assertTrue($registration->start('reg_wrong', 'reg.wrong@example.test', 'password123', 'password123')['ok']);
    $code = (string) $mailer->lastCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    for ($i = 1; $i <= 4; $i++) {
        $result = $registration->verify($wrong);
        assertFalse($result['ok']);
        assertFalse($result['restart']);
        assertContains('Incorrect verification code.', $result['errors']['code'][0]);
        assertSame($i, $_SESSION['pending_registration']['attempts']);
    }

    $fifth = $registration->verify($wrong);
    assertFalse($fifth['ok']);
    assertTrue($fifth['restart']);
    assertContains('Too many incorrect codes', $fifth['errors']['code'][0]);
    assertFalse(isset($_SESSION['pending_registration']));
    assertNull($users->findByUsername('reg_wrong'));
});

test('expired verification code is rejected while pending state remains for resend', function (): void {
    [$registration, $users, $mailer] = registrationTestEnv();
    assertTrue($registration->start('reg_expired', 'reg.expired@example.test', 'password123', 'password123')['ok']);
    $code = (string) $mailer->lastCode();
    $_SESSION['pending_registration']['otp_expires_at'] = time() - 1;

    $result = $registration->verify($code);
    assertFalse($result['ok']);
    assertFalse($result['restart']);
    assertContains('expired', strtolower($result['errors']['code'][0]));
    assertTrue(isset($_SESSION['pending_registration']));
    assertNull($users->findByUsername('reg_expired'));
});

test('valid otp creates verified user, sends welcome email, and clears pending', function (): void {
    [$registration, $users, $mailer] = registrationTestEnv();
    assertTrue($registration->start('reg_good', 'Reg.Good@Example.Test', 'password123', 'password123')['ok']);
    $code = (string) $mailer->lastCode();
    $_SESSION['pending_registration']['shown'] = true;

    $result = $registration->verify($code);

    assertTrue($result['ok'], 'verify failed: ' . json_encode($result['errors']));
    assertNotNull($result['user_id']);
    assertFalse($result['restart']);
    assertFalse(isset($_SESSION['pending_registration']));

    $user = $users->findById((int) $result['user_id']);
    assertNotNull($user);
    assertSame('reg_good', $user['username']);
    assertSame('reg.good@example.test', $user['email']);
    assertNotNull($user['email_verified_at']);
    assertSame(1, (int) $user['session_version']);
    assertTrue(password_verify('password123', (string) $user['password_hash']));

    assertSame(2, count($mailer->sent));
    $welcome = $mailer->sent[1];
    assertSame('reg.good@example.test', $welcome['to_email']);
    assertContains('Welcome to Notes', $welcome['subject']);
    assertContains('reg_good', $welcome['text']);
});

test('verification conflict at create time is handled as restartable failure', function (): void {
    [$registration, $users, $mailer] = registrationTestEnv();
    assertTrue($registration->start('reg_race', 'reg.race@example.test', 'password123', 'password123')['ok']);
    $code = (string) $mailer->lastCode();
    createVerifiedTestUser('reg_race_existing', 'password123', 'reg.race@example.test');

    $result = $registration->verify($code);

    assertFalse($result['ok']);
    assertTrue($result['restart']);
    assertTrue(isset($result['errors']['email']));
    assertContains('Email is already registered', $result['errors']['email'][0]);
    assertFalse(isset($_SESSION['pending_registration']));
    assertNull($users->findByUsername('reg_race'));
});

test('resend respects cooldown, invalidates old code, and resets first view', function (): void {
    [$registration, , $mailer, $otp] = registrationTestEnv();
    assertTrue($registration->start('reg_resend', 'reg.resend@example.test', 'password123', 'password123')['ok']);
    $firstCode = (string) $mailer->lastCode();
    $_SESSION['pending_registration']['shown'] = true;

    $blocked = $registration->resend();
    assertFalse($blocked['ok']);
    assertTrue(isset($blocked['errors']['code']));
    assertContains('wait', strtolower($blocked['errors']['code'][0]));
    assertSame(1, count($mailer->sent));

    $_SESSION['pending_registration']['resend_after'] = time() - 1;
    $resent = $registration->resend();
    assertTrue($resent['ok'], 'resend failed: ' . json_encode($resent['errors']));
    assertSame(2, count($mailer->sent));
    $secondCode = (string) $mailer->lastCode();
    assertSame(1, preg_match('/^\d{6}$/', $secondCode));
    assertTrue($otp->verify($secondCode, (string) $_SESSION['pending_registration']['otp_hash']));
    assertSame(0, $_SESSION['pending_registration']['attempts']);
    assertSame(false, $_SESSION['pending_registration']['shown']);
    assertTrue((int) $_SESSION['pending_registration']['resend_after'] > time());

    if ($firstCode !== $secondCode) {
        $old = $registration->verify($firstCode);
        assertFalse($old['ok'], 'old OTP must be invalidated after resend');
        assertSame(1, $_SESSION['pending_registration']['attempts']);
    }

    $ok = $registration->verify($secondCode);
    assertTrue($ok['ok'], 'new OTP should verify');
});

test('resend failure keeps pending state and allows another resend later', function (): void {
    [$registration, , $mailer] = registrationTestEnv();
    assertTrue($registration->start('reg_resendfail', 'reg.resendfail@example.test', 'password123', 'password123')['ok']);
    $code = (string) $mailer->lastCode();
    $_SESSION['pending_registration']['resend_after'] = time() - 1;
    $mailer->failWith = new RuntimeException('smtp down');

    $result = $registration->resend();
    assertFalse($result['ok']);
    assertTrue(isset($result['errors']['code']));
    assertContains('Could not send verification email', $result['errors']['code'][0]);
    assertTrue(isset($_SESSION['pending_registration']));
    assertSame(1, count($mailer->sent));

    $mailer->failWith = null;
    $_SESSION['pending_registration']['resend_after'] = time() - 1;
    assertTrue($registration->resend()['ok']);
    assertSame(2, count($mailer->sent));
});

test('verify page redirects to register without pending state or on refresh', function (): void {
    [$registration, , $mailer, , $controller] = registrationTestEnv();

    $noPending = $controller->showVerify(new Request('GET', '/register/verify'));
    assertSame(302, $noPending->getStatus());
    assertSame('/register', $noPending->getHeader('Location'));
    assertTrue(isset($_SESSION['_flash']['warning']));

    $_SESSION = [];
    assertTrue($registration->start('reg_refresh', 'reg.refresh@example.test', 'password123', 'password123')['ok']);
    assertNotNull($mailer->lastCode());

    $first = $controller->showVerify(new Request('GET', '/register/verify'));
    assertSame(200, $first->getStatus());
    $body = $first->getBody();
    assertContains('name="code"', $body);
    assertContains('reg.refresh@example.test', $body);
    assertContains('name="_csrf"', $body);
    assertContains('action="/register/verify"', $body);
    assertContains('action="/register/verify/resend"', $body);
    assertContains('class="auth-clay-card"', $body);
    assertFalse(str_contains($body, 'public-nav'));
    assertSame(true, $_SESSION['pending_registration']['shown']);

    $refresh = $controller->showVerify(new Request('GET', '/register/verify'));
    assertSame(302, $refresh->getStatus());
    assertSame('/register', $refresh->getHeader('Location'));
    assertFalse($registration->hasPending());
    assertTrue(isset($_SESSION['_flash']['warning']));
});

test('registration verify and resend controllers require csrf and handle codes', function (): void {
    [$registration, $users, $mailer, , $controller, $csrf] = registrationTestEnv();

    foreach (['verify', 'resend'] as $method) {
        $e = assertThrows(
            fn () => $controller->{$method}(formRequest('/register/verify', ['code' => '123456'])),
            HttpException::class
        );
        assertSame(403, $e->status, $method);
    }

    assertTrue($registration->start('reg_ctrl', 'reg.ctrl@example.test', 'password123', 'password123')['ok']);
    $code = (string) $mailer->lastCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    $bad = $controller->verify(formRequest('/register/verify', [
        '_csrf' => $csrf->token(),
        'code' => $wrong,
    ]));
    assertSame(422, $bad->getStatus());
    assertContains('Incorrect verification code.', $bad->getBody());
    assertNull($users->findByUsername('reg_ctrl'));

    $ok = $controller->verify(formRequest('/register/verify', [
        '_csrf' => $csrf->token(),
        'code' => $code,
    ]));
    assertSame(302, $ok->getStatus());
    assertSame('/login', $ok->getHeader('Location'));
    assertNotNull($users->findByUsername('reg_ctrl'));
    assertFalse(isset($_SESSION['pending_registration']));
    assertTrue(isset($_SESSION['_flash']['success']));
});

test('resend controller resets first view and redirects back to verify page', function (): void {
    [$registration, , $mailer, , $controller, $csrf] = registrationTestEnv();
    assertTrue($registration->start('reg_ctrlresend', 'reg.ctrlresend@example.test', 'password123', 'password123')['ok']);
    $_SESSION['pending_registration']['resend_after'] = time() - 1;

    $first = $controller->showVerify(new Request('GET', '/register/verify'));
    assertSame(200, $first->getStatus());

    $resend = $controller->resend(formRequest('/register/verify/resend', ['_csrf' => $csrf->token()]));
    assertSame(302, $resend->getStatus());
    assertSame('/register/verify', $resend->getHeader('Location'));
    assertSame(false, $_SESSION['pending_registration']['shown']);
    assertSame(2, count($mailer->sent));

    $page = $controller->showVerify(new Request('GET', '/register/verify'));
    assertSame(200, $page->getStatus());
    assertContains('A new verification code has been sent.', $page->getBody());
});

test('verify controller redirects to register when pending state is missing', function (): void {
    [, , , , $controller, $csrf] = registrationTestEnv();

    $response = $controller->verify(formRequest('/register/verify', [
        '_csrf' => $csrf->token(),
        'code' => '123456',
    ]));

    assertSame(302, $response->getStatus());
    assertSame('/register', $response->getHeader('Location'));
    assertTrue(isset($_SESSION['_flash']['warning']));
});
