<?php

declare(strict_types=1);

use App\Validator;

test('validator collects errors for required length pattern and same', function (): void {
    $validator = new Validator([
        'username' => 'ab',
        'password' => 'short',
        'password_confirmation' => 'other',
    ]);

    $validator
        ->required('missing', 'Missing')
        ->length('username', 3, 30, 'Username')
        ->pattern('username', '/^[A-Za-z0-9_]+$/', 'Bad username')
        ->length('password', 8, 200, 'Password')
        ->same('password_confirmation', 'password', 'Passwords do not match.');

    assertFalse($validator->passes());
    $errors = $validator->errors();
    assertTrue(isset($errors['missing']));
    assertTrue(isset($errors['username']));
    assertTrue(isset($errors['password']));
    assertTrue(isset($errors['password_confirmation']));
});

test('validator passes for valid input', function (): void {
    $validator = new Validator([
        'username' => 'valid_user',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $validator
        ->required('username', 'Username')
        ->length('username', 3, 30, 'Username')
        ->pattern('username', '/^[A-Za-z0-9_]+$/', 'Bad username')
        ->required('password', 'Password')
        ->length('password', 8, 200, 'Password')
        ->same('password_confirmation', 'password', 'Passwords do not match.');

    assertTrue($validator->passes());
    assertSame([], $validator->errors());
});
