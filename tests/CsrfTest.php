<?php

declare(strict_types=1);

use App\Csrf;
use App\Request;

test('csrf token is stable per session', function (): void {
    $_SESSION = [];
    $csrf = new Csrf();

    $token = $csrf->token();

    assertSame(64, strlen($token));
    assertSame($token, $csrf->token());
    assertSame($token, (new Csrf())->token());
});

test('csrf validate accepts matching token and rejects wrong or missing', function (): void {
    $_SESSION = [];
    $csrf = new Csrf();
    $token = $csrf->token();

    assertTrue($csrf->validate($token));
    assertFalse($csrf->validate('wrong-token'));
    assertFalse($csrf->validate(''));
    assertFalse($csrf->validate(null));
});

test('csrf validate fails when no token exists in session', function (): void {
    $_SESSION = [];

    assertFalse((new Csrf())->validate('anything'));
});

test('csrf check accepts form field and header token', function (): void {
    $_SESSION = [];
    $csrf = new Csrf();
    $token = $csrf->token();

    $form = new Request('POST', '/register', [], http_build_query(['_csrf' => $token]), [], [
        'content-type' => 'application/x-www-form-urlencoded',
    ]);
    assertTrue($csrf->check($form));

    $header = new Request('POST', '/api/notes', [], '{}', [], [
        'content-type' => 'application/json',
        'X-CSRF-Token' => $token,
    ]);
    assertTrue($csrf->check($header));
});

test('csrf check rejects missing or wrong token', function (): void {
    $_SESSION = [];
    $csrf = new Csrf();
    $csrf->token();

    assertFalse($csrf->check(new Request('POST', '/login', [], 'username=a')));

    $wrong = new Request('POST', '/login', [], http_build_query(['_csrf' => 'bad']), [], [
        'content-type' => 'application/x-www-form-urlencoded',
    ]);
    assertFalse($csrf->check($wrong));

    $wrongHeader = new Request('POST', '/api/notes', [], '{}', [], [
        'X-CSRF-Token' => 'bad',
    ]);
    assertFalse($csrf->check($wrongHeader));
});
