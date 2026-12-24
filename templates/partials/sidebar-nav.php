<?php

declare(strict_types=1);

use App\View;

$username = is_array($authUser ?? null) ? (string) ($authUser['username'] ?? '') : '';
$initial = $username !== '' ? strtoupper(substr($username, 0, 1)) : '?';
$path = is_string($currentPath ?? null) ? $currentPath : '/';
$offcanvas = (bool) ($offcanvas ?? false);
$isCreate = $path === '/notes/create';
$isNotes = str_starts_with($path, '/notes') && !$isCreate;
?>
<div class="app-sidebar__inner">
    <div class="app-sidebar__brand-row">
        <a href="/notes" class="app-brand app-brand--light">
            <span class="brand-mark">
                <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
            </span>
            <span<?= $offcanvas ? ' id="appSidebarLabel"' : '' ?>>Notes</span>
        </a>
        <?php if ($offcanvas): ?>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close navigation"></button>
        <?php endif; ?>
    </div>

    <div class="app-sidebar__eyebrow">Workspace</div>

    <nav class="app-sidebar__nav" aria-label="Workspace">
        <a class="app-sidebar__link<?= $isNotes ? ' is-active' : '' ?>" href="/notes"
            <?= $isNotes ? 'aria-current="page"' : '' ?>>
            <i class="bi bi-journal-text" aria-hidden="true"></i>
            <span>My notes</span>
        </a>
        <a class="app-sidebar__link<?= $isCreate ? ' is-active' : '' ?>" href="/notes/create"
            <?= $isCreate ? 'aria-current="page"' : '' ?>>
            <i class="bi bi-plus-square" aria-hidden="true"></i>
            <span>New note</span>
        </a>
    </nav>

    <div class="app-sidebar__footer">
        <div class="app-user">
            <span class="app-avatar" aria-hidden="true"><?= View::e($initial) ?></span>
            <div>
                <div class="app-user__name"><?= View::e($username) ?></div>
                <div class="app-user__caption">Signed in</div>
            </div>
        </div>
        <form method="post" action="/logout">
            <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">
            <button type="submit" class="btn btn-outline-light btn-sm w-100">
                <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Logout
            </button>
        </form>
    </div>
</div>
