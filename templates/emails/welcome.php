<?php

declare(strict_types=1);

use App\View;

$username = (string) ($username ?? '');
$loginInstruction = (string) ($loginInstruction ?? 'You can now log in with your username or your email address.');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome to Notes</title>
</head>
<body style="margin:0;padding:24px;background:#f5efe4;font-family:Arial,Helvetica,sans-serif;color:#1e1819;">
    <div style="max-width:520px;margin:0 auto;padding:28px;background:#fffdf8;border:1px solid #d9cec0;border-radius:8px;">
        <h1 style="margin:0 0 16px;font-size:24px;line-height:1.2;">Welcome to Notes</h1>
        <p style="margin:0 0 12px;">Hi <?= View::e($username) ?>,</p>
        <p style="margin:0 0 12px;">Your account is ready and your email address is verified.</p>
        <p style="margin:0 0 12px;"><?= View::e($loginInstruction) ?></p>
        <p style="margin:0;color:#6e6062;font-size:14px;">Thanks for joining Notes.</p>
    </div>
</body>
</html>
