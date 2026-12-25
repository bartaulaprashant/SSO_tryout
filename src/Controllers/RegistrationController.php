<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Csrf;
use App\Flash;
use App\HttpException;
use App\Registration;
use App\Request;
use App\Response;
use App\View;

final class RegistrationController
{
    public function __construct(
        private readonly View $view,
        private readonly Registration $registration,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string, string> $params */
    public function showVerify(Request $request, array $params = []): Response
    {
        if (!$this->registration->hasPending()) {
            Flash::add('warning', 'Please start registration again.');

            return (new Response())->redirect('/register');
        }

        if ($this->registration->wasShown()) {
            $this->registration->clear();
            Flash::add('warning', 'Please start registration again.');

            return (new Response())->redirect('/register');
        }

        $this->registration->markShown();

        return $this->renderVerify([], [], Flash::pull());
    }

    /** @param array<string, string> $params */
    public function verify(Request $request, array $params = []): Response
    {
        $this->requireCsrf($request);

        if (!$this->registration->hasPending()) {
            Flash::add('warning', 'Please start registration again.');

            return (new Response())->redirect('/register');
        }

        $result = $this->registration->verify((string) $request->input('code', ''));

        if ($result['ok']) {
            Flash::add('success', 'Email verified. Your account is ready. Please log in.');

            return (new Response())->redirect('/login');
        }

        if ($result['restart']) {
            Flash::add('danger', $this->firstError($result['errors']));

            return (new Response())->redirect('/register');
        }

        return $this->renderVerify($result['errors'], [], [])->status(422);
    }

    /** @param array<string, string> $params */
    public function resend(Request $request, array $params = []): Response
    {
        $this->requireCsrf($request);

        if (!$this->registration->hasPending()) {
            Flash::add('warning', 'Please start registration again.');

            return (new Response())->redirect('/register');
        }

        $result = $this->registration->resend();
        if ($result['ok']) {
            Flash::add('success', 'A new verification code has been sent.');

            return (new Response())->redirect('/register/verify');
        }

        return $this->renderVerify($result['errors'], [], [])->status(422);
    }

    /**
     * @param array<string, array<int, string>> $errors
     * @param array<string, string> $old
     * @param array<string, array<int, string>> $flash
     */
    private function renderVerify(array $errors, array $old, array $flash): Response
    {
        return (new Response())->html($this->view->render('auth/verify-email', [
            'title' => 'Verify email',
            'csrfToken' => $this->csrf->token(),
            'errors' => $errors,
            'old' => $old,
            'email' => $this->registration->pendingEmail() ?? '',
            'authUser' => null,
            'flash' => $flash,
        ], 'layout_auth'));
    }

    /** @param array<string, array<int, string>> $errors */
    private function firstError(array $errors): string
    {
        foreach ($errors as $messages) {
            if ($messages !== []) {
                return $messages[0];
            }
        }

        return 'Please start registration again.';
    }

    private function requireCsrf(Request $request): void
    {
        if (!$this->csrf->check($request)) {
            throw new HttpException(403, 'Invalid CSRF token');
        }
    }
}
