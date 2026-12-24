<?php

declare(strict_types=1);

use App\View;

/** @var array<string, array<int, string>> $errors */
$errors = $errors ?? [];
$old = $old ?? ['title' => '', 'body' => ''];
$isEdit = isset($note['id']);
$hasAttachment = !empty($note['attachment_path']);
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <?= View::partial('partials/page-header', [
            'eyebrow' => 'Note',
            'title' => $title ?? 'Note',
            'subtitle' => $isEdit
                ? 'Update your note or replace its attachment.'
                : 'Capture a thought, a plan, or something worth keeping.',
        ]) ?>

        <div class="surface-card">
            <?= View::partial('partials/form-errors', ['errors' => $errors]) ?>

            <form method="post" action="<?= View::e($action ?? '/notes/create') ?>" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="_csrf" value="<?= View::e($csrfToken ?? '') ?>">
                <div class="mb-3">
                    <label for="title" class="form-label">Title</label>
                    <input type="text" class="form-control" id="title" name="title"
                           value="<?= View::e($old['title'] ?? '') ?>"
                           maxlength="120" required>
                </div>
                <div class="mb-3">
                    <label for="body" class="form-label">Body</label>
                    <textarea class="form-control" id="body" name="body" rows="12"
                              maxlength="10000" required><?= View::e($old['body'] ?? '') ?></textarea>
                </div>
                <div class="mb-4">
                    <label for="attachment" class="form-label">Attachment (optional)</label>
                    <?php if ($hasAttachment): ?>
                        <div class="current-attachment">
                            <i class="bi bi-paperclip" aria-hidden="true"></i>
                            <span>Current:</span>
                            <a href="/notes/<?= (int) $note['id'] ?>/attachment"><?= View::e($note['attachment_name'] ?? 'attachment') ?></a>
                            <span class="text-muted">— uploading a new file replaces it.</span>
                        </div>
                    <?php endif; ?>
                    <input type="file" class="form-control" id="attachment" name="attachment"
                           accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,image/jpeg,image/png,image/webp,application/pdf,text/plain">
                    <div class="form-text">jpeg, png, webp, pdf, or txt; max 2 MB.</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2" aria-hidden="true"></i>Save note
                    </button>
                    <a class="btn btn-outline-secondary" href="<?= $isEdit ? '/notes/' . (int) $note['id'] : '/notes' ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
