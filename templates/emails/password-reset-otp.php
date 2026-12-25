<?php

declare(strict_types=1);

use App\View;

$username = (string) ($username ?? '');
$code = (string) ($code ?? '');
$minutes = (int) ($minutes ?? 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset your password</title>
</head>
<body style="margin:0;padding:24px;background:#f5efe4;font-family:Arial,Helvetica,sans-serif;color:#1e1819;">
    <div style="max-width:520px;margin:0 auto;padding:28px;background:#fffdf8;border:1px solid #d9cec0;border-radius:8px;">
        <h1 style="margin:0 0 16px;font-size:24px;line-height:1.2;">Reset your password</h1>
        <p style="margin:0 0 12px;">Hi <?= View::e($username) ?>,</p>
        <p style="margin:0 0 12px;">Use this code to reset your Notes password:</p>
        <p style="margin:0 0 16px;font-size:30px;font-weight:700;letter-spacing:6px;color:#8a2335;"><?= View::e($code) ?></p>
        <p style="margin:0;color:#6e6062;font-size:14px;">This code expires in <?= View::e((string) $minutes) ?> minutes. If you did not request a password reset, ignore this email.</p>
    </div>
</body>
</html>
