<?php

declare(strict_types=1);

use App\Paginator;
use App\View;

/** @var array<int, array<string, mixed>> $notes */
$notes = $notes ?? [];
/** @var string $query */
$query = $query ?? '';
/** @var Paginator $paginator */
$pageUrl = static function (int $page) use ($query): string {
    $params = [];
    if ($query !== '') {
        $params['q'] = $query;
    }
    if ($page > 1) {
        $params['page'] = $page;
    }

    return '/notes' . ($params === [] ? '' : '?' . http_build_query($params));
};
$noteCount = $paginator->total;
$subtitle = $query !== ''
    ? 'Search results for “' . $query . '” · ' . $noteCount . ' ' . ($noteCount === 1 ? 'note' : 'notes')
    : 'Search, write, and keep your ideas close.';
?>
<?= View::partial('partials/page-header', [
    'eyebrow' => 'Library',
    'title' => 'My Notes',
    'subtitle' => $subtitle,
    'actions' => [
        ['label' => 'New note', 'href' => '/notes/create', 'icon' => 'bi-plus-lg', 'variant' => 'primary'],
    ],
]) ?>

<form method="get" action="/notes" class="search-panel">
    <div class="input-group app-search">
        <span class="input-group-text" id="search-icon">
            <i class="bi bi-search" aria-hidden="true"></i>
        </span>
        <input type="search" class="form-control" name="q" value="<?= View::e($query) ?>"
               placeholder="Search title and body…" aria-label="Search notes" aria-describedby="search-icon">
        <button class="btn btn-primary" type="submit">Search</button>
        <?php if ($query !== ''): ?>
            <a class="btn btn-outline-secondary" href="/notes">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($notes === []): ?>
    <?php if ($query !== ''): ?>
        <?= View::partial('partials/empty-state', [
            'icon' => 'bi-search',
            'title' => 'No matching notes',
            'message' => 'No notes matched “' . $query . '”. Try a different keyword.',
            'action' => [
                'label' => 'Clear search',
                'href' => '/notes',
                'icon' => 'bi-x-lg',
                'variant' => 'outline-secondary',
            ],
        ]) ?>
    <?php else: ?>
        <?= View::partial('partials/empty-state', [
            'icon' => 'bi-journal-plus',
            'title' => 'No notes yet',
            'message' => 'Write your first note and it will show up here.',
            'action' => [
                'label' => 'Create your first note',
                'href' => '/notes/create',
                'icon' => 'bi-plus-lg',
                'variant' => 'primary',
            ],
        ]) ?>
    <?php endif; ?>
<?php else: ?>
    <div class="note-list">
        <?php foreach ($notes as $note): ?>
            <?php
            $created = (new DateTimeImmutable((string) $note['created_at']))->format('Y-m-d H:i');
            $excerpt = strlen((string) $note['body']) > 160
                ? substr((string) $note['body'], 0, 160) . '…'
                : (string) $note['body'];
            $hasAttachment = !empty($note['attachment_path']);
            ?>
            <a class="note-card" href="/notes/<?= (int) $note['id'] ?>">
                <div class="note-card__top">
                    <div>
                        <h2 class="note-card__title"><?= View::e($note['title']) ?></h2>
                        <p class="note-card__excerpt"><?= View::e($excerpt) ?></p>
                    </div>
                    <i class="bi bi-arrow-up-right note-card__arrow" aria-hidden="true"></i>
                </div>
                <div class="note-card__meta">
                    <span>
                        <i class="bi bi-clock me-1" aria-hidden="true"></i><?= View::e($created) ?>
                    </span>
                    <?php if ($hasAttachment): ?>
                        <span class="app-badge app-badge--sage">
                            <i class="bi bi-paperclip" aria-hidden="true"></i>Attachment
                        </span>
                    <?php endif; ?>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($paginator->totalPages > 1): ?>
        <nav class="mt-4" aria-label="Notes pagination">
            <ul class="pagination justify-content-center mb-1 app-pagination">
                <li class="page-item <?= $paginator->hasPrev() ? '' : 'disabled' ?>">
                    <a class="page-link" href="<?= View::e($pageUrl($paginator->page - 1)) ?>"
                       <?= $paginator->hasPrev() ? '' : 'tabindex="-1" aria-disabled="true"' ?>>
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>Previous
                    </a>
                </li>
                <?php for ($p = 1; $p <= $paginator->totalPages; $p++): ?>
                    <li class="page-item <?= $p === $paginator->page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= View::e($pageUrl($p)) ?>"
                           <?= $p === $paginator->page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $paginator->hasNext() ? '' : 'disabled' ?>">
                    <a class="page-link" href="<?= View::e($pageUrl($paginator->page + 1)) ?>"
                       <?= $paginator->hasNext() ? '' : 'tabindex="-1" aria-disabled="true"' ?>>
                        Next<i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a>
                </li>
            </ul>
            <p class="app-pagination__summary">
                Page <?= (int) $paginator->page ?> of <?= (int) $paginator->totalPages ?>
                · <?= (int) $paginator->total ?> note<?= $paginator->total === 1 ? '' : 's' ?>
            </p>
        </nav>
    <?php endif; ?>
<?php endif; ?>
