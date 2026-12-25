<?php

declare(strict_types=1);

use App\Auth;
use App\Controllers\NoteController;
use App\Csrf;
use App\Database;
use App\Repositories\NoteRepository;
use App\Repositories\UserRepository;
use App\Request;
use App\Upload;
use App\View;

function designTestController(): array
{
    $_SESSION = [];
    $_COOKIE = [];
    $pdo = Database::pdo();
    $auth = new Auth(new UserRepository($pdo));
    $csrf = new Csrf();
    $notes = new NoteRepository($pdo);
    $view = new View(BASE_PATH . '/templates');
    $controller = new NoteController($view, $auth, $csrf, $notes, new Upload());

    return [$controller, $auth, $csrf, $notes, $view];
}

function designTestLogin(Auth $auth, string $username): int
{
    return loginVerifiedTestUser($auth, $username);
}

test('shared partials render escaped fragments without layout', function (): void {
    $errors = View::partial('partials/form-errors', [
        'errors' => ['title' => ['<b>Bad</b> title']],
    ]);

    assertContains('app-alert--danger', $errors);
    assertContains('&lt;b&gt;Bad&lt;/b&gt; title', $errors);
    assertFalse(str_contains($errors, '<b>Bad</b>'), 'error partial must escape messages');
    assertFalse(str_contains($errors, '<html'), 'partial must not render layout');

    $header = View::partial('partials/page-header', [
        'eyebrow' => 'Library',
        'title' => 'My <Notes>',
        'subtitle' => 'Sub',
        'actions' => [
            ['label' => 'New note', 'href' => '/notes/create', 'icon' => 'bi-plus-lg', 'variant' => 'primary'],
            [
                'label' => 'Delete',
                'method' => 'post',
                'action' => '/notes/7/delete',
                'icon' => 'bi-trash',
                'variant' => 'outline-danger',
                'confirm' => 'Delete?',
                'csrfToken' => 'csrf-tok',
            ],
        ],
    ]);

    assertContains('class="page-header"', $header);
    assertContains('My &lt;Notes&gt;', $header);
    assertContains('bi bi-plus-lg', $header);
    assertContains('href="/notes/create"', $header);
    assertContains('<form method="post" action="/notes/7/delete"', $header);
    assertContains('name="_csrf" value="csrf-tok"', $header);
    assertContains('onsubmit="return confirm(&quot;Delete?&quot;)"', $header);
    assertFalse(str_contains($header, '<html'), 'partial must not render layout');

    $empty = View::partial('partials/empty-state', [
        'icon' => 'bi-journal-plus',
        'title' => 'No notes yet',
        'message' => 'Nothing <here>',
        'action' => ['label' => 'Create', 'href' => '/notes/create'],
    ]);
    assertContains('class="empty-state"', $empty);
    assertContains('Nothing &lt;here&gt;', $empty);
    assertContains('bi-journal-plus', $empty);
    assertContains('href="/notes/create"', $empty);
});

test('layout uses public shell when logged out and app sidebar shell when logged in', function (): void {
    $view = new View(BASE_PATH . '/templates');
    $originalUri = $_SERVER['REQUEST_URI'] ?? null;

    try {
        $_SERVER['REQUEST_URI'] = '/';
        $public = $view->render('home', [
            'title' => 'Home',
            'authUser' => null,
            'csrfToken' => 'tok',
            'flash' => [],
        ]);

        assertContains('class="public-shell"', $public);
        assertContains('class="public-nav"', $public);
        assertContains('bootstrap-icons', $public);
        assertContains('fonts.googleapis.com', $public);
        assertContains('Notes App', $public);
        assertFalse(str_contains($public, 'class="app-sidebar'), 'public shell must not include sidebar');
        assertFalse(str_contains($public, 'id="appSidebar"'), 'public shell must not include offcanvas');

        $_SERVER['REQUEST_URI'] = '/notes';
        $app = $view->render('home', [
            'title' => 'Home',
            'authUser' => ['id' => 5, 'username' => '<alice>'],
            'csrfToken' => 'tok',
            'flash' => ['success' => ['Saved <ok>']],
        ]);

        assertContains('class="app-shell"', $app);
        assertContains('class="app-sidebar d-none d-lg-flex"', $app);
        assertContains('id="appSidebar"', $app);
        assertContains('data-bs-toggle="offcanvas"', $app);
        assertContains('class="app-sidebar__link is-active" href="/notes"', $app);
        assertContains('aria-current="page"', $app);
        assertContains('&lt;alice&gt;', $app);
        assertFalse(str_contains($app, '<alice>'), 'sidebar must escape username');
        assertContains('app-alert--success', $app);
        assertContains('Saved &lt;ok&gt;', $app);
        assertFalse(str_contains($app, 'class="public-nav"'), 'app shell must not include public navbar');
    } finally {
        if ($originalUri === null) {
            unset($_SERVER['REQUEST_URI']);
        } else {
            $_SERVER['REQUEST_URI'] = $originalUri;
        }
    }
});

test('authenticated note pages use design classes and partials', function (): void {
    [$controller, $auth, , $notes] = designTestController();
    $userId = designTestLogin($auth, 'design_ui_user');
    $id = $notes->create($userId, 'Design note', 'Design body');

    $index = $controller->index(new Request('GET', '/notes'));
    $indexBody = $index->getBody();
    assertSame(200, $index->getStatus());
    assertContains('class="app-shell"', $indexBody);
    assertContains('class="app-sidebar d-none d-lg-flex"', $indexBody);
    assertContains('class="page-header"', $indexBody);
    assertContains('class="search-panel"', $indexBody);
    assertContains('class="note-list"', $indexBody);
    assertContains('class="note-card"', $indexBody);
    assertContains('Design note', $indexBody);
    assertFalse(str_contains($indexBody, 'list-group-item'), 'old list-group markup should be gone');

    $show = $controller->show(new Request('GET', '/notes/' . $id), ['id' => (string) $id]);
    $showBody = $show->getBody();
    assertContains('class="surface-card note-content-card"', $showBody);
    assertContains('note-body', $showBody);
    assertContains('name="_csrf"', $showBody);
    assertContains('bi-trash', $showBody);
    assertContains('/notes/' . $id . '/edit', $showBody);
    assertContains('Back to notes', $showBody);

    $form = $controller->edit(new Request('GET', '/notes/' . $id . '/edit'), ['id' => (string) $id]);
    $formBody = $form->getBody();
    assertContains('class="surface-card"', $formBody);
    assertContains('Edit Note', $formBody);
    assertContains('enctype="multipart/form-data"', $formBody);
    assertContains('name="_csrf"', $formBody);
    assertFalse(str_contains($formBody, 'current-attachment'), 'note without attachment should not show current strip');
});

test('auth pages use banking split-shell layout without navigation header', function (): void {
    $view = new View(BASE_PATH . '/templates');

    $login = $view->render('auth/login', [
        'title' => 'Login',
        'csrfToken' => 'login-tok',
        'errors' => [],
        'old' => ['username' => 'alice'],
        'authUser' => null,
        'flash' => [],
    ], 'layout_auth');

    assertContains('class="auth-shell"', $login);
    assertContains('class="auth-brand"', $login);
    assertContains('class="auth-main"', $login);
    assertContains('class="auth-brand__mark"', $login);
    assertContains('class="auth-brand__name"', $login);
    assertContains('class="auth-brand__tag"', $login);
    assertContains('auth-brand__headline', $login);
    assertContains('Banking,', $login);
    assertContains('auth-brand__copy', $login);
    assertContains('auth-brand__legal', $login);
    assertContains('class="auth-main__inner"', $login);
    assertContains('class="form-control auth-input"', $login);
    assertContains('name="_csrf" value="login-tok"', $login);
    assertContains('name="remember"', $login);
    assertContains('bi-box-arrow-in-right', $login);
    assertContains('Username or email', $login);
    assertContains('href="/forgot-password"', $login);
    assertContains('class="auth-secure"', $login);
    assertFalse(str_contains($login, 'public-nav'), 'auth page must not render public navbar');
    assertFalse(str_contains($login, 'app-sidebar'), 'auth page must not render sidebar');
    assertFalse(str_contains($login, '<nav>'), 'auth page must not render navigation markup');
    assertFalse(str_contains($login, 'app-footer'), 'auth page must not render app footer');

    $register = $view->render('auth/register', [
        'title' => 'Register',
        'csrfToken' => 'register-tok',
        'errors' => ['username' => ['Username is already taken.']],
        'old' => ['username' => '<bob>', 'email' => '<bob@example.test>'],
        'authUser' => null,
        'flash' => ['success' => ['Welcome']],
    ], 'layout_auth');

    assertContains('class="auth-panel"', $register);
    assertContains('Step 1 of 2 · Account', $register);
    assertContains('name="_csrf" value="register-tok"', $register);
    assertContains('value="&lt;bob&gt;"', $register);
    assertContains('name="email"', $register);
    assertContains('value="&lt;bob@example.test&gt;"', $register);
    assertContains('Username is already taken.', $register);
    assertContains('app-alert--success', $register);
    assertFalse(str_contains($register, 'public-nav'));
    assertFalse(str_contains($register, '<nav>'), 'register page must not render navigation markup');
});

test('new auth flow pages use banking layout, csrf, partials, and no navigation', function (): void {
    $view = new View(BASE_PATH . '/templates');
    $pages = [
        'auth/verify-email' => [
            'extra' => ['email' => 'ver@example.test'],
            'email' => 'ver@example.test',
            'step' => 'Step 2 of 2 · Verify email',
            'hasOtp' => true,
            'actions' => ['/register/verify', '/register/verify/resend'],
            'links' => ['/register'],
        ],
        'auth/forgot-password' => [
            'extra' => [],
            'email' => null,
            'step' => 'Step 1 of 2 · Request code',
            'hasOtp' => false,
            'actions' => ['/forgot-password'],
            'links' => ['/login'],
        ],
        'auth/reset-password' => [
            'extra' => ['old' => ['email' => 'res@example.test']],
            'email' => 'res@example.test',
            'step' => 'Step 2 of 2 · New password',
            'hasOtp' => true,
            'actions' => ['/reset-password'],
            'links' => ['/forgot-password', '/login'],
        ],
    ];

    foreach ($pages as $template => $contract) {
        $html = $view->render($template, array_merge([
            'title' => 'Auth flow',
            'csrfToken' => 'tok-' . $template,
            'errors' => ['code' => ['Incorrect <code>']],
            'old' => [],
            'authUser' => null,
            'flash' => ['success' => ['Saved']],
        ], $contract['extra']), 'layout_auth');

        assertContains('class="auth-panel"', $html, $template . ' must have auth-panel');
        assertContains('name="_csrf" value="tok-' . $template . '"', $html, $template . ' must have csrf');
        assertContains('form-control auth-input', $html, $template . ' must have form-control auth-input');
        assertContains('auth-btn', $html, $template . ' must have auth-btn');
        assertContains('Incorrect &lt;code&gt;', $html, $template . ' must show error');
        assertFalse(str_contains($html, 'Incorrect <code>'), $template . ' must escape errors');
        assertContains('app-alert--success', $html, $template . ' must have success flash');
        assertFalse(str_contains($html, 'public-nav'), $template . ' must not render navbar');
        assertFalse(str_contains($html, 'app-sidebar'), $template . ' must not render sidebar');
        assertFalse(str_contains($html, '<nav>'), $template . ' must not render navigation');
        assertFalse(str_contains($html, 'app-footer'), $template . ' must not render footer');
        if ($contract['hasOtp']) {
            assertContains('auth-input--otp', $html, $template . ' must have otp input');
        }
        assertContains('class="auth-secure"', $html, $template . ' must have security footer');
        assertContains($contract['step'], $html, $template . ' must show its flow progress');
        if ($contract['email'] !== null) {
            assertContains($contract['email'], $html, $template . ' must show the supplied email');
        }
        foreach ($contract['actions'] as $action) {
            assertContains('action="' . $action . '"', $html, $template . ' must retain its form action');
        }
        foreach ($contract['links'] as $link) {
            assertContains('href="' . $link . '"', $html, $template . ' must retain its link');
        }
    }

    $verify = $view->render('auth/verify-email', [
        'title' => 'Verify email',
        'csrfToken' => 't',
        'errors' => [],
        'old' => [],
        'email' => '<ver@example.test>',
        'authUser' => null,
        'flash' => [],
    ], 'layout_auth');
    assertContains('&lt;ver@example.test&gt;', $verify);
    assertFalse(str_contains($verify, '<ver@example.test>'));
    assertContains('name="code"', $verify);
    assertContains('action="/register/verify"', $verify);
    assertContains('action="/register/verify/resend"', $verify);
    assertContains('href="/register"', $verify);
});

test('auth pages render animated neutral triangle shapes above glass and below the form', function (): void {
    $view = new View(BASE_PATH . '/templates');

    $login = $view->render('auth/login', [
        'title' => 'Login',
        'csrfToken' => 'login-tok',
        'errors' => [],
        'old' => [],
        'authUser' => null,
        'flash' => [],
    ], 'layout_auth');

    $register = $view->render('auth/register', [
        'title' => 'Register',
        'csrfToken' => 'register-tok',
        'errors' => [],
        'old' => [],
        'authUser' => null,
        'flash' => [],
    ], 'layout_auth');

    foreach ([$login, $register] as $html) {
        assertContains('class="auth-shapes" aria-hidden="true"', $html);
        for ($shape = 1; $shape <= 12; $shape++) {
            assertContains('class="auth-shape auth-shape--' . $shape . ' auth-slot--', $html);
        }
        assertTrue(
            substr_count($html, 'class="auth-shape ') === 12,
            'auth page must render 12 triangle shapes'
        );
        preg_match_all('/auth-slot--(\d+)/', $html, $slotMatches);
        assertTrue(count($slotMatches[1]) === 12, 'each auth shape must receive a random position slot');
        assertTrue(count(array_unique($slotMatches[1])) === 12, 'auth shape slots must be unique per render');
        foreach ($slotMatches[1] as $slot) {
            assertTrue((int) $slot >= 1 && (int) $slot <= 24, 'auth shape slot must be in the 1-24 pool, got ' . $slot);
        }
        $glassPos = strpos($html, 'class="auth-glass"');
        $shapesPos = strpos($html, 'class="auth-shapes"');
        $brandContentPos = strpos($html, 'class="auth-brand__content"');
        $mainPos = strpos($html, 'class="auth-main"');
        assertTrue(
            $glassPos !== false && $shapesPos !== false && $brandContentPos !== false && $mainPos !== false
                && $glassPos < $shapesPos && $shapesPos < $brandContentPos && $brandContentPos < $mainPos,
            'auth shapes must paint above the glass/strings and below the brand panel'
        );
    }

    $css = (string) file_get_contents(BASE_PATH . '/public/css/app.css');
    assertContains('.auth-shapes', $css);
    assertContains('*:not(.auth-string):not(.auth-shape)', $css);
    assertContains('calc(var(--auth-shape-duration, 24s) * var(--auth-shape-slowdown))', $css);
    assertTrue(
        preg_match_all('/\.auth-slot--(\d+)\s*\{[^}]*top:\s*[\d.]+%;[^}]*left:\s*[\d.]+%;[^}]*\}/', $css, $slotRules) === 24,
        'auth shape CSS must define 24 random position slots'
    );
    assertTrue(
        (bool) preg_match('/\.auth-shapes\s*\{[^}]*z-index:\s*0;[^}]*\}/', $css),
        '.auth-shapes must layer above the glass independently of DOM order'
    );
    assertContains('.auth-brand__content', $css);
    assertContains('clip-path: polygon(50% 0%, 100% 100%, 0% 100%)', $css);
    assertContains('@keyframes auth-shapes-rotate', $css);
    assertContains('@keyframes auth-shapes-drift', $css);
    assertContains('@keyframes auth-shapes-pulse', $css);
    assertTrue(
        (bool) preg_match('/\.auth-shape\s*\{[^}]*will-change:\s*transform;[^}]*\}/', $css),
        '.auth-shape must opt into transform compositing'
    );

    $shapeKeyframes = '';
    foreach (['auth-shapes-rotate', 'auth-shapes-drift', 'auth-shapes-pulse'] as $name) {
        assertTrue(
            (bool) preg_match(
                '/@keyframes\s+' . preg_quote($name, '/') . '\s*\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}/',
                $css,
                $keyframe
            ),
            'missing keyframes ' . $name
        );
        $shapeKeyframes .= $keyframe[0];
        preg_match_all('/([a-z-]+)\s*:/', $keyframe[0], $properties);
        foreach ($properties[1] as $property) {
            assertTrue(
                in_array($property, ['transform', 'opacity'], true),
                $name . ' must animate transform and opacity only, found ' . $property
            );
        }
        assertTrue(
            substr_count($keyframe[0], 'opacity:') === 3,
            $name . ' must animate opacity on every keyframe step'
        );
        assertTrue(
            preg_match('/0%\s*\{\s*transform:\s*translate3d\(0, 0, 0\)\s*rotate\((-?\d+)deg\)\s*scale\(([0-9.]+)\);/', $keyframe[0], $startFrame) === 1
                && preg_match('/100%\s*\{\s*transform:\s*translate3d\(0, 0, 0\)\s*rotate\((-?\d+)deg\)\s*scale\(([0-9.]+)\);/', $keyframe[0], $endFrame) === 1
                && (((int) $endFrame[1] - (int) $startFrame[1]) % 360 === 0)
                && (float) $startFrame[2] === (float) $endFrame[2],
            $name . ' must loop seamlessly (rotation multiple of 360deg, matching scale/translate)'
        );
    }

    preg_match_all('/--auth-shape-size:\s*(\d+)px/', $css, $sizes);
    assertTrue(count($sizes[1]) === 12, 'each auth shape must declare a base size');
    preg_match_all('/scale\(([0-9.]+)\)/', $shapeKeyframes, $scales);
    assertTrue(count($scales[1]) > 0, 'shape keyframes must declare scale bounds');
    $minScale = min(array_map('floatval', $scales[1]));
    $maxScale = max(array_map('floatval', $scales[1]));
    assertTrue($maxScale - $minScale >= 0.25, 'shape keyframes must play with a visible scale range');
    foreach ($sizes[1] as $size) {
        assertTrue(
            (int) $size >= 24 && (int) $size <= 30,
            'auth shape base size must stay small (24-30px), got ' . $size
        );
        $renderedMin = (float) $size * $minScale;
        $renderedMax = (float) $size * $maxScale;
        assertTrue(
            $renderedMin >= 21 && $renderedMax <= 36,
            'auth shape box x scale must stay within 21-36px, got ' . $renderedMin . '-' . $renderedMax
        );
    }

    $reducedStart = strrpos($css, '@media (prefers-reduced-motion: reduce)');
    assertTrue($reducedStart !== false, 'auth reduced-motion media block must exist');
    $reducedCss = substr($css, $reducedStart);
    assertTrue(
        (bool) preg_match('/\.auth-shape\s*\{\s*--auth-shape-slowdown:\s*1\.5;\s*\}/', $reducedCss),
        'reduced motion must slow auth shape animation inside the reduced-motion media block'
    );
    assertFalse(
        (bool) preg_match('/\.auth-shape\s*\{[^}]*animation:\s*none/', $reducedCss),
        'reduced motion must keep auth shapes gently animating'
    );
});

test('auth banking styles and animated string assets exist', function (): void {
    $css = (string) file_get_contents(BASE_PATH . '/public/css/app.css');
    assertContains('@keyframes auth-strings-flow', $css);
    assertFalse(str_contains($css, 'auth-strings-flow-mirrored'), 'strings must all flow downward without tiling');
    assertContains('translate3d(0, -18vh, 0)', $css);
    assertContains('translate3d(0, 118vh, 0)', $css);
    assertContains('aspect-ratio: 1440 / 200', $css);
    assertContains('background-repeat: no-repeat', $css);
    assertContains('animation-delay: -3.33s', $css);
    assertContains('animation-delay: -6.67s', $css);
    assertContains('*:not(.auth-string)', $css);
    assertContains('.auth-glass', $css);
    assertContains('.auth-main', $css);
    assertContains('.auth-input', $css);
    assertContains('.auth-btn', $css);
    assertContains('backdrop-filter', $css);
    assertContains('.auth-input--otp', $css);
    assertContains('.auth-secure', $css);
    assertContains('.auth-steps', $css);
    assertContains('prefers-reduced-motion', $css);
    assertContains('grid-template-columns: minmax(420px, 44%) minmax(0, 1fr)', $css);
    foreach (['a', 'b', 'c'] as $suffix) {
        assertTrue(
            is_file(BASE_PATH . '/public/img/auth-strings-' . $suffix . '.svg'),
            'auth string SVG ' . strtoupper($suffix) . ' must exist'
        );
    }
    assertTrue(is_file(BASE_PATH . '/templates/layout_auth.php'), 'auth layout must exist');
});

test('design system document and tokens stay present', function (): void {
    $doc = BASE_PATH . '/docs/_config/design-system.md';
    assertTrue(is_file($doc), 'docs/_config/design-system.md must exist');
    $contents = (string) file_get_contents($doc);
    foreach ([
        'Cormorant Garamond',
        'Bootstrap Icons',
        'Auth pages',
        '--color-maroon-600',
        'partials/page-header.php',
        'Checklist for Any New Page',
    ] as $needle) {
        assertContains($needle, $contents);
    }

    $css = (string) file_get_contents(BASE_PATH . '/public/css/app.css');
    assertContains('--color-maroon-600', $css);
    assertContains('.auth-shell', $css);
    assertContains('.note-card', $css);
    assertContains('prefers-reduced-motion', $css);
});
