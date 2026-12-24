<?php

declare(strict_types=1);

use App\View;

$authUser = $authUser ?? null;
$isLoggedIn = is_array($authUser);
?>
<section class="hero">
    <div class="eyebrow eyebrow--light">Notes App</div>
    <h1 class="hero__title">Write it down. Make it yours.</h1>
    <p class="hero__lead">
        A private, characterful place for your notes — searchable, organized,
        and ready for attachments, with a clean JSON API underneath.
    </p>
    <div class="hero__actions">
        <?php if ($isLoggedIn): ?>
            <a class="btn btn-primary" href="/notes">
                <i class="bi bi-journal-text me-2" aria-hidden="true"></i>Open my notes
            </a>
            <a class="btn btn-outline-light" href="/notes/create">
                <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>New note
            </a>
        <?php else: ?>
            <a class="btn btn-primary" href="/register">
                <i class="bi bi-person-plus me-2" aria-hidden="true"></i>Create account
            </a>
            <a class="btn btn-outline-light" href="/login">
                <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Log in
            </a>
        <?php endif; ?>
    </div>
    <span class="hero__stamp" aria-hidden="true">N</span>
</section>

<section class="feature-grid" aria-label="Features">
    <article class="feature-card">
        <span class="icon-tile icon-tile--maroon">
            <i class="bi bi-shield-lock" aria-hidden="true"></i>
        </span>
        <h2 class="feature-card__title">Private by default</h2>
        <p class="feature-card__text">Your notes and files stay scoped to your account.</p>
    </article>
    <article class="feature-card">
        <span class="icon-tile icon-tile--gold">
            <i class="bi bi-search" aria-hidden="true"></i>
        </span>
        <h2 class="feature-card__title">Search &amp; pagination</h2>
        <p class="feature-card__text">Find phrases across titles and bodies in a click.</p>
    </article>
    <article class="feature-card">
        <span class="icon-tile icon-tile--sage">
            <i class="bi bi-paperclip" aria-hidden="true"></i>
        </span>
        <h2 class="feature-card__title">Attachments</h2>
        <p class="feature-card__text">Keep a validated file alongside any note.</p>
    </article>
    <article class="feature-card">
        <span class="icon-tile icon-tile--blush">
            <i class="bi bi-braces" aria-hidden="true"></i>
        </span>
        <h2 class="feature-card__title">JSON API</h2>
        <p class="feature-card__text">Manage notes from scripts with session auth and CSRF.</p>
    </article>
</section>
