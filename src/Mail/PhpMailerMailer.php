<?php

declare(strict_types=1);

namespace App\Mail;

use App\Config;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Throwable;

final class PhpMailerMailer implements Mailer
{
    public function isConfigured(): bool
    {
        return trim((string) Config::get('SMTP_HOST', '')) !== ''
            && trim((string) Config::get('MAIL_FROM_ADDRESS', '')) !== '';
    }

    public function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody = ''
    ): void {
        $host = trim((string) Config::get('SMTP_HOST', ''));
        $from = trim((string) Config::get('MAIL_FROM_ADDRESS', ''));
        if ($host === '' || $from === '') {
            throw new RuntimeException('Email service is not configured.');
        }

        $port = Config::int('SMTP_PORT', 587);
        if ($port < 1 || $port > 65535) {
            throw new RuntimeException('Email service port is invalid.');
        }

        $encryption = strtolower(trim((string) Config::get('SMTP_ENCRYPTION', 'tls')));
        $secure = match ($encryption) {
            '', 'none' => '',
            'tls' => PHPMailer::ENCRYPTION_STARTTLS,
            'ssl' => PHPMailer::ENCRYPTION_SMTPS,
            default => throw new RuntimeException('Email service encryption setting is invalid.'),
        };

        $username = trim((string) Config::get('SMTP_USERNAME', ''));
        $password = (string) Config::get('SMTP_PASSWORD', '');
        $fromName = trim((string) Config::get('MAIL_FROM_NAME', 'Notes'));
        if ($fromName === '') {
            $fromName = 'Notes';
        }
        $timeout = max(1, Config::int('SMTP_TIMEOUT', 10));

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->CharSet = 'UTF-8';
            $mail->SMTPDebug = 0;
            $mail->Host = $host;
            $mail->Port = $port;
            $mail->Timeout = $timeout;
            $mail->SMTPSecure = $secure;
            $mail->SMTPAuth = $username !== '';
            if ($mail->SMTPAuth) {
                $mail->Username = $username;
                $mail->Password = $password;
            }
            $mail->setFrom($from, $fromName);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;
            $mail->send();
        } catch (Throwable $e) {
            error_log('Mail send failed: ' . $e->getMessage());
            throw new RuntimeException('Email could not be sent. Please try again.', 0, $e);
        }
    }
}
