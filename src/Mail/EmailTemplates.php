<?php

declare(strict_types=1);

namespace App\Mail;

use App\Otp;
use App\View;

final class EmailTemplates
{
    /** @return array{subject: string, html: string, text: string} */
    public function registrationOtp(string $username, string $code): array
    {
        $minutes = (int) (Otp::TTL_SECONDS / 60);
        $subject = 'Your Notes verification code';
        $html = View::partial('emails/registration-otp', [
            'username' => $username,
            'code' => $code,
            'minutes' => $minutes,
        ]);
        $text = "Hi {$username},\n\n"
            . "Your Notes verification code is: {$code}\n\n"
            . "This code expires in {$minutes} minutes. If you did not create a Notes account, ignore this email.\n";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }

    /** @return array{subject: string, html: string, text: string} */
    public function passwordResetOtp(string $username, string $code): array
    {
        $minutes = (int) (Otp::TTL_SECONDS / 60);
        $subject = 'Reset your Notes password';
        $html = View::partial('emails/password-reset-otp', [
            'username' => $username,
            'code' => $code,
            'minutes' => $minutes,
        ]);
        $text = "Hi {$username},\n\n"
            . "Your Notes password reset code is: {$code}\n\n"
            . "This code expires in {$minutes} minutes. If you did not request a password reset, ignore this email.\n";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }

    /** @return array{subject: string, html: string, text: string} */
    public function welcome(string $username): array
    {
        return $this->welcomeWith($username, false);
    }

    /** @return array{subject: string, html: string, text: string} */
    public function welcomeGoogle(string $username): array
    {
        return $this->welcomeWith($username, true);
    }

    /** @return array{subject: string, html: string, text: string} */
    private function welcomeWith(string $username, bool $google): array
    {
        $subject = 'Welcome to Notes';
        $htmlInstruction = $google
            ? 'You can now log in using the Continue with Google button.'
            : 'You can now log in with your username or your email address.';
        $textInstruction = $google
            ? 'You can log in using the Continue with Google button.'
            : 'You can log in with your username or email address.';
        $html = View::partial('emails/welcome', [
            'username' => $username,
            'loginInstruction' => $htmlInstruction,
        ]);
        $text = "Hi {$username},\n\n"
            . "Welcome to Notes. Your account is ready and your email is verified.\n\n"
            . "{$textInstruction}\n";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }
}
