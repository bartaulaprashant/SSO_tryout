<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Flash;
use App\Request;
use App\Response;
use App\View;

final class HomeController
{
    public function __construct(
        private readonly View $view,
        private readonly Auth $auth,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $html = $this->view->render('home', [
            'title' => 'Home',
            'authUser' => $this->auth->user(),
            'csrfToken' => $this->csrf->token(),
            'flash' => Flash::pull(),
        ]);

        return (new Response())->html($html);
    }
}
