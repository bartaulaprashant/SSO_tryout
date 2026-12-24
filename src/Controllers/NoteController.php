<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Flash;
use App\HttpException;
use App\Paginator;
use App\Repositories\NoteRepository;
use App\Request;
use App\Response;
use App\Upload;
use App\Validator;
use App\View;
use Throwable;

final class NoteController
{
    public function __construct(
        private readonly View $view,
        private readonly Auth $auth,
        private readonly Csrf $csrf,
        private readonly NoteRepository $notes,
        private readonly Upload $upload
    ) {
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return (new Response())->redirect('/login');
        }

        $userId = (int) $user['id'];
        $rawQuery = $request->query('q', '');
        $query = is_string($rawQuery) ? trim($rawQuery) : '';
        $rawPage = $request->query('page', '1');
        $page = is_string($rawPage) && ctype_digit($rawPage) ? (int) $rawPage : 1;

        $perPage = 10;
        $total = $this->notes->countForUser($userId, $query);
        $paginator = Paginator::create($page, $perPage, $total);
        $notes = $this->notes->searchForUser(
            $userId,
            $query,
            $paginator->perPage,
            $paginator->offset()
        );

        return (new Response())->html($this->view->render('notes/index', [
            'title' => 'My Notes',
            'notes' => $notes,
            'query' => $query,
            'paginator' => $paginator,
            'authUser' => $user,
            'csrfToken' => $this->csrf->token(),
            'flash' => Flash::pull(),
        ]));
    }

    /** @param array<string, string> $params */
    public function showCreate(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return (new Response())->redirect('/login');
        }

        return (new Response())->html($this->renderForm(
            $user,
            null,
            '/notes/create',
            'New Note',
            [],
            ['title' => '', 'body' => '']
        ));
    }

    /** @param array<string, string> $params */
    public function store(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return (new Response())->redirect('/login');
        }

        $this->requireCsrf($request);

        $title = trim((string) $request->input('title', ''));
        $body = (string) $request->input('body', '');
        $errors = $this->validateNote($title, $body);

        if ($errors !== []) {
            return (new Response())->html($this->renderForm(
                $user,
                null,
                '/notes/create',
                'New Note',
                $errors,
                ['title' => $title, 'body' => $body]
            ), 422);
        }

        $attachment = null;
        $file = $request->file('attachment');
        if ($this->hasUpload($file)) {
            $stored = $this->upload->store($file);
            if (!$stored['ok']) {
                return (new Response())->html($this->renderForm(
                    $user,
                    null,
                    '/notes/create',
                    'New Note',
                    ['attachment' => [$stored['error'] ?? 'File upload failed.']],
                    ['title' => $title, 'body' => $body]
                ), 422);
            }
            $attachment = [
                'path' => (string) $stored['path'],
                'name' => (string) $stored['name'],
                'mime' => (string) $stored['mime'],
                'size' => (int) $stored['size'],
            ];
        }

        try {
            $id = $this->notes->create((int) $user['id'], $title, $body, $attachment);
        } catch (Throwable $e) {
            if ($attachment !== null) {
                $this->upload->delete($attachment['path']);
            }
            throw $e;
        }
        Flash::add('success', 'Note created.');

        return (new Response())->redirect('/notes/' . $id);
    }

    /** @param array<string, string> $params */
    public function show(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return (new Response())->redirect('/login');
        }

        $note = $this->findOwnedNote($params, (int) $user['id']);

        return (new Response())->html($this->view->render('notes/show', [
            'title' => $note['title'],
            'note' => $note,
            'authUser' => $user,
            'csrfToken' => $this->csrf->token(),
            'flash' => Flash::pull(),
        ]));
    }

    /** @param array<string, string> $params */
    public function edit(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return (new Response())->redirect('/login');
        }

        $note = $this->findOwnedNote($params, (int) $user['id']);

        return (new Response())->html($this->renderForm(
            $user,
            $note,
            '/notes/' . $note['id'] . '/edit',
            'Edit Note',
            [],
            ['title' => $note['title'], 'body' => $note['body']]
        ));
    }

    /** @param array<string, string> $params */
    public function update(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return (new Response())->redirect('/login');
        }

        $this->requireCsrf($request);

        $note = $this->findOwnedNote($params, (int) $user['id']);
        $title = trim((string) $request->input('title', ''));
        $body = (string) $request->input('body', '');
        $errors = $this->validateNote($title, $body);

        if ($errors !== []) {
            return (new Response())->html($this->renderForm(
                $user,
                $note,
                '/notes/' . $note['id'] . '/edit',
                'Edit Note',
                $errors,
                ['title' => $title, 'body' => $body]
            ), 422);
        }

        $attachment = null;
        $file = $request->file('attachment');
        if ($this->hasUpload($file)) {
            $stored = $this->upload->store($file);
            if (!$stored['ok']) {
                return (new Response())->html($this->renderForm(
                    $user,
                    $note,
                    '/notes/' . $note['id'] . '/edit',
                    'Edit Note',
                    ['attachment' => [$stored['error'] ?? 'File upload failed.']],
                    ['title' => $title, 'body' => $body]
                ), 422);
            }
            $attachment = [
                'path' => (string) $stored['path'],
                'name' => (string) $stored['name'],
                'mime' => (string) $stored['mime'],
                'size' => (int) $stored['size'],
            ];
        }

        try {
            $updated = $this->notes->updateForUser(
                (int) $note['id'],
                (int) $user['id'],
                $title,
                $body,
                $attachment
            );
        } catch (Throwable $e) {
            if ($attachment !== null) {
                $this->upload->delete($attachment['path']);
            }
            throw $e;
        }

        if (!$updated) {
            if ($attachment !== null) {
                $this->upload->delete($attachment['path']);
            }
            throw new HttpException(404);
        }

        $oldPath = $note['attachment_path'] ?? null;
        if ($attachment !== null
            && is_string($oldPath)
            && $oldPath !== ''
            && $oldPath !== $attachment['path']
        ) {
            $this->upload->delete($oldPath);
        }

        Flash::add('success', 'Note updated.');

        return (new Response())->redirect('/notes/' . $note['id']);
    }

    /** @param array<string, string> $params */
    public function destroy(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return (new Response())->redirect('/login');
        }

        $this->requireCsrf($request);

        $note = $this->findOwnedNote($params, (int) $user['id']);
        $deleted = $this->notes->deleteForUser((int) $note['id'], (int) $user['id']);
        if (!$deleted) {
            throw new HttpException(404);
        }

        $path = $note['attachment_path'] ?? null;
        if (is_string($path) && $path !== '') {
            $this->upload->delete($path);
        }

        Flash::add('success', 'Note deleted.');

        return (new Response())->redirect('/notes');
    }

    /** @param array<string, string> $params */
    public function attachment(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return (new Response())->redirect('/login');
        }

        $note = $this->findOwnedNote($params, (int) $user['id']);
        $storedName = $note['attachment_path'] ?? null;
        if (!is_string($storedName) || $storedName === '') {
            throw new HttpException(404, 'Attachment not found');
        }

        $path = $this->upload->resolve($storedName);
        if ($path === null || !is_file($path)) {
            throw new HttpException(404, 'Attachment not found');
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new HttpException(404, 'Attachment not found');
        }

        $mime = $note['attachment_mime'] ?? null;
        $name = $note['attachment_name'] ?? null;

        return (new Response())->file(
            $content,
            is_string($mime) && $mime !== '' ? $mime : 'application/octet-stream',
            is_string($name) && $name !== '' ? $name : 'attachment'
        );
    }

    /** @param array<string, string> $params */
    private function findOwnedNote(array $params, int $userId): array
    {
        $id = $params['id'] ?? '';
        if (!is_string($id) || !ctype_digit($id)) {
            throw new HttpException(404);
        }

        $note = $this->notes->findForUser((int) $id, $userId);
        if ($note === null) {
            throw new HttpException(404);
        }

        return $note;
    }

    /** @return array<string, array<int, string>> */
    private function validateNote(string $title, string $body): array
    {
        $validator = new Validator(['title' => $title, 'body' => $body]);
        $validator
            ->required('title', 'Title')
            ->length('title', 1, 120, 'Title')
            ->required('body', 'Body')
            ->length('body', 1, 10000, 'Body');

        return $validator->errors();
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed>|null $note
     * @param array<string, array<int, string>> $errors
     * @param array{title: string, body: string} $old
     */
    private function renderForm(
        array $user,
        ?array $note,
        string $action,
        string $pageTitle,
        array $errors,
        array $old
    ): string {
        return $this->view->render('notes/form', [
            'title' => $pageTitle,
            'note' => $note,
            'action' => $action,
            'errors' => $errors,
            'old' => $old,
            'authUser' => $user,
            'csrfToken' => $this->csrf->token(),
            'flash' => [],
        ]);
    }

    private function hasUpload(mixed $file): bool
    {
        return is_array($file)
            && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    private function requireCsrf(Request $request): void
    {
        if (!$this->csrf->check($request)) {
            throw new HttpException(403, 'Invalid CSRF token');
        }
    }
}
