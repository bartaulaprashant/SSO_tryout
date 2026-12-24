<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Csrf;
use App\Flash;
use App\GoogleAuth;
use App\HttpException;
use App\Request;
use App\Response;

final class GoogleAuthController
{
    public function __construct(
        private readonly GoogleAuth $google,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string, string> $params */
    public function start(Request $request, array $params = []): Response
    {
        if (!$this->csrf->check($request)) {
            throw new HttpException(403, 'Invalid CSRF token');
        }

        if (!$this->google->isConfigured()) {
            Flash::add('error', 'Google sign-in is not configured.');

            return (new Response())->redirect('/login');
        }

        return (new Response())->redirect($this->google->startUrl());
    }

    /** @param array<string, string> $params */
    public function callback(Request $request, array $params = []): Response
    {
        $result = $this->google->handleCallback($request->queryAll());

        if (!$result['ok']) {
            Flash::add('error', 'Google sign-in failed. Please try again.');

            return (new Response())->redirect('/login');
        }

        Flash::add('success', 'Logged in with Google.');

        return (new Response())->redirect('/notes');
    }
}
