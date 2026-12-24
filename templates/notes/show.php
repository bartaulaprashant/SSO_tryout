<?php

declare(strict_types=1);

use App\View;

/** @var array<string, mixed> $note */
$created = (new DateTimeImmutable((string) $note['created_at']))->format('Y-m-d H:i');
$updated = (new DateTimeImmutable((string) $note['updated_at']))->format('Y-m-d H:i');
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <?= View::partial('partials/page-header', [
            'eyebrow' => 'Note',
            'title' => (string) $note['title'],
            'subtitle' => 'Created ' . $created . ' · Updated ' . $updated,
            'actions' => [
                [
                    'label' => 'Edit',
                    'href' => '/notes/' . (int) $note['id'] . '/edit',
                    'icon' => 'bi-pencil',
                    'variant' => 'outline-primary',
                ],
                [
                    'label' => 'Delete',
                    'method' => 'post',
                    'action' => '/notes/' . (int) $note['id'] . '/delete',
                    'icon' => 'bi-trash',
                    'variant' => 'outline-danger',
                    'confirm' => 'Delete this note?',
                    'csrfToken' => $csrfToken ?? '',
                ],
            ],
        ]) ?>

        <div class="surface-card note-content-card">
            <div class="note-body"><?= View::e($note['body']) ?></div>
        </div>

        <?php if (!empty($note['attachment_path'])): ?>
            <div class="surface-card attachment-card">
                <div class="attachment-card__info">
                    <span class="icon-tile icon-tile--sage">
                        <i class="bi bi-paperclip" aria-hidden="true"></i>
                    </span>
                    <div>
                        <div class="attachment-card__name"><?= View::e($note['attachment_name'] ?? 'Attachment') ?></div>
                        <div class="attachment-card__meta">
                            <?= View::e($note['attachment_mime'] ?? '') ?>
                            <?php if (!empty($note['attachment_size'])): ?>
                                · <?= (int) $note['attachment_size'] ?> bytes
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <a class="btn btn-outline-secondary" href="/notes/<?= (int) $note['id'] ?>/attachment">
                    <i class="bi bi-download me-2" aria-hidden="true"></i>Download
                </a>
            </div>
        <?php endif; ?>

        <div class="mt-3">
            <a class="btn btn-link px-0" href="/notes">
                <i class="bi bi-arrow-left me-2" aria-hidden="true"></i>Back to notes
            </a>
        </div>
    </div>
</div>
