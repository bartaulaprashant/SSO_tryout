<?php

declare(strict_types=1);

use App\View;

$authUser = $authUser ?? null;
$csrfToken = is_string($csrfToken ?? null) ? $csrfToken : '';
$flash = is_array($flash ?? null) ? $flash : [];
$isAppShell = is_array($authUser);
$currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$username = $isAppShell ? (string) ($authUser['username'] ?? '') : '';
$initial = $username !== '' ? strtoupper(substr($username, 0, 1)) : '?';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::e($title ?? 'Notes') ?> — Notes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/css/app.css" rel="stylesheet">
</head>
<body>
<?php if ($isAppShell): ?>
    <div class="app-shell">
        <aside class="app-sidebar d-none d-lg-flex">
            <?= View::partial('partials/sidebar-nav', [
                'authUser' => $authUser,
                'csrfToken' => $csrfToken,
                'currentPath' => $currentPath,
                'offcanvas' => false,
            ]) ?>
        </aside>

        <div class="offcanvas offcanvas-start app-sidebar--offcanvas" tabindex="-1" id="appSidebar" aria-labelledby="appSidebarLabel">
            <?= View::partial('partials/sidebar-nav', [
                'authUser' => $authUser,
                'csrfToken' => $csrfToken,
                'currentPath' => $currentPath,
                'offcanvas' => true,
            ]) ?>
        </div>

        <div class="app-main">
            <header class="app-mobilebar d-lg-none">
                <button class="app-menu-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Open navigation">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
                <a href="/notes" class="app-brand app-brand--light">
                    <span class="brand-mark">
                        <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
                    </span>
                    <span>Notes</span>
                </a>
                <span class="app-avatar app-avatar--sm" aria-hidden="true"><?= View::e($initial) ?></span>
            </header>

            <main class="app-content">
                <?= View::partial('partials/flash', ['flash' => $flash]) ?>
                <?= $content ?>
            </main>

            <footer class="app-footer">Basic PHP Application</footer>
        </div>
    </div>
<?php else: ?>
    <div class="public-shell">
        <nav class="public-nav" aria-label="Main navigation">
            <div class="container public-nav__inner">
                <a href="/" class="app-brand app-brand--light">
                    <span class="brand-mark">
                        <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
                    </span>
                    <span>Notes</span>
                </a>
                <div class="public-nav__actions">
                    <a class="public-nav__link" href="/login">Login</a>
                    <a class="btn btn-primary btn-sm" href="/register">
                        <i class="bi bi-person-plus me-2" aria-hidden="true"></i>Register
                    </a>
                </div>
            </div>
        </nav>

        <main class="public-main">
            <?= View::partial('partials/flash', ['flash' => $flash]) ?>
            <?= $content ?>
        </main>

        <footer class="app-footer">Basic PHP Application</footer>
    </div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
