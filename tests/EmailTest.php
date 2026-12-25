<?php

declare(strict_types=1);

use App\Config;
use App\Mail\EmailTemplates;
use App\Mail\PhpMailerMailer;
use App\Otp;
use App\Validator;

test('otp generates six digit codes, hashes them, and verifies', function (): void {
    $otp = new Otp();
    $code = $otp->generate();
    assertSame(6, strlen($code));
    assertSame(1, preg_match('/^\d{6}$/', $code));

    $hash = $otp->hash($code);
    assertFalse($hash === $code);
    assertTrue(password_verify($code, $hash));
    assertTrue($otp->verify($code, $hash));

    $wrong = $code === '000000' ? '111111' : '000000';
    assertFalse($otp->verify($wrong, $hash));
    assertFalse($otp->verify('abcdef', $hash));
    assertFalse($otp->verify('12345', $hash));
    assertFalse($otp->verify('', $hash));
    assertFalse($otp->verify($code, ''));

    assertSame(600, Otp::TTL_SECONDS);
    assertSame(60, Otp::RESEND_COOLDOWN_SECONDS);
    assertSame(5, Otp::MAX_ATTEMPTS);
    assertTrue($otp->expiresTimestamp() > time());
    assertTrue($otp->resendTimestamp() > time());
    assertTrue(strtotime($otp->expiresAt()) !== false);
});

test('validator email rule accepts valid addresses and rejects invalid ones', function (): void {
    foreach (['a@b.co', 'first.last+tag@example.test', 'USER@Example.TEST'] as $email) {
        $validator = new Validator(['email' => $email]);
        $validator->required('email', 'Email')->email('email', 'Email');
        assertTrue($validator->passes(), 'Should accept email: ' . $email);
    }

    $invalid = [
        '',
        'plain',
        'missing@tld',
        'a@b',
        'with space@example.test',
        str_repeat('a', 250) . '@example.test',
    ];
    foreach ($invalid as $email) {
        $validator = new Validator(['email' => $email]);
        $validator->required('email', 'Email')->email('email', 'Email');
        assertFalse($validator->passes(), 'Should reject email: ' . $email);
        assertTrue(isset($validator->errors()['email']));
    }
});

test('email templates include escaped username and code in html and text', function (): void {
    $templates = new EmailTemplates();

    $otpMail = $templates->registrationOtp('<bob>', '123456');
    assertContains('Your Notes verification code', $otpMail['subject']);
    assertContains('&lt;bob&gt;', $otpMail['html']);
    assertContains('123456', $otpMail['html']);
    assertFalse(str_contains($otpMail['html'], '<bob>'), 'OTP email HTML must escape username');
    assertContains('<bob>', $otpMail['text']);
    assertContains('123456', $otpMail['text']);

    $resetMail = $templates->passwordResetOtp('<alice>', '654321');
    assertContains('Reset your Notes password', $resetMail['subject']);
    assertContains('&lt;alice&gt;', $resetMail['html']);
    assertContains('654321', $resetMail['html']);
    assertFalse(str_contains($resetMail['html'], '<alice>'), 'reset email HTML must escape username');
    assertContains('654321', $resetMail['text']);
    assertContains('<alice>', $resetMail['text']);

    $welcome = $templates->welcome('<carol>');
    assertContains('Welcome to Notes', $welcome['subject']);
    assertContains('&lt;carol&gt;', $welcome['html']);
    assertFalse(str_contains($welcome['html'], '<carol>'), 'welcome email HTML must escape username');
    assertContains('<carol>', $welcome['text']);
    assertContains('username or your email address', $welcome['html']);
    assertContains('username or email address', $welcome['text']);

    $googleWelcome = $templates->welcomeGoogle('<dave>');
    assertContains('Welcome to Notes', $googleWelcome['subject']);
    assertContains('&lt;dave&gt;', $googleWelcome['html']);
    assertFalse(str_contains($googleWelcome['html'], '<dave>'), 'google welcome email HTML must escape username');
    assertContains('<dave>', $googleWelcome['text']);
    assertContains('Continue with Google', $googleWelcome['html']);
    assertContains('Continue with Google', $googleWelcome['text']);
});

test('php mailer reports missing configuration without network calls', function (): void {
    $keys = ['SMTP_HOST', 'SMTP_PORT', 'SMTP_ENCRYPTION', 'SMTP_USERNAME', 'SMTP_PASSWORD', 'SMTP_TIMEOUT', 'MAIL_FROM_ADDRESS', 'MAIL_FROM_NAME'];
    $previous = [];
    foreach ($keys as $key) {
        $previous[$key] = Config::get($key);
    }

    try {
        Config::set('SMTP_HOST', '');
        Config::set('MAIL_FROM_ADDRESS', 'info@example.test');
        $mailer = new PhpMailerMailer();
        assertFalse($mailer->isConfigured());
        $e = assertThrows(
            fn () => $mailer->send('to@example.test', 'To', 'Subject', '<p>Hi</p>', 'Hi'),
            RuntimeException::class
        );
        assertContains('not configured', $e->getMessage());

        Config::set('SMTP_HOST', 'smtp.example.test');
        Config::set('MAIL_FROM_ADDRESS', '');
        assertFalse($mailer->isConfigured());
        $e = assertThrows(
            fn () => $mailer->send('to@example.test', 'To', 'Subject', '<p>Hi</p>', 'Hi'),
            RuntimeException::class
        );
        assertContains('not configured', $e->getMessage());

        Config::set('MAIL_FROM_ADDRESS', 'info@example.test');
        assertTrue($mailer->isConfigured());

        Config::set('SMTP_PORT', '99999');
        $e = assertThrows(
            fn () => $mailer->send('to@example.test', 'To', 'Subject', '<p>Hi</p>', 'Hi'),
            RuntimeException::class
        );
        assertContains('port is invalid', $e->getMessage());

        Config::set('SMTP_PORT', '587');
        Config::set('SMTP_ENCRYPTION', 'bogus');
        $e = assertThrows(
            fn () => $mailer->send('to@example.test', 'To', 'Subject', '<p>Hi</p>', 'Hi'),
            RuntimeException::class
        );
        assertContains('encryption setting is invalid', $e->getMessage());
    } finally {
        foreach ($previous as $key => $value) {
            Config::set($key, $value ?? '');
        }
    }
});
