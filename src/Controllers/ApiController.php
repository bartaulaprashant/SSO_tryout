<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Paginator;
use App\Repositories\NoteRepository;
use App\Request;
use App\Response;
use App\Upload;
use App\Validator;

final class ApiController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly Csrf $csrf,
        private readonly NoteRepository $notes,
        private readonly Upload $upload
    ) {
    }

    /** @param array<string, string> $params */
    public function health(Request $request, array $params = []): Response
    {
        return (new Response())->json(['status' => 'ok']);
    }

    /** @param array<string, string> $params */
    public function csrf(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->error(401, 'unauthenticated', 'Authentication required.');
        }

        return (new Response())->json(['csrf_token' => $this->csrf->token()]);
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->error(401, 'unauthenticated', 'Authentication required.');
        }

        $userId = (int) $user['id'];
        $rawQuery = $request->query('q', '');
        $query = is_string($rawQuery) ? trim($rawQuery) : '';
        $rawPage = $request->query('page', '1');
        $page = is_string($rawPage) && ctype_digit($rawPage) ? (int) $rawPage : 1;

        $perPage = 10;
        $total = $this->notes->countForUser($userId, $query);
        $paginator = Paginator::create($page, $perPage, $total);
        $rows = $this->notes->searchForUser(
            $userId,
            $query,
            $paginator->perPage,
            $paginator->offset()
        );

        return (new Response())->json([
            'data' => array_map(fn (array $note): array => $this->noteJson($note), $rows),
            'meta' => [
                'page' => $paginator->page,
                'per_page' => $paginator->perPage,
                'total' => $paginator->total,
                'total_pages' => $paginator->totalPages,
            ],
        ]);
    }

    /** @param array<string, string> $params */
    public function store(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->error(401, 'unauthenticated', 'Authentication required.');
        }

        if (!$this->csrf->validate($request->header('X-CSRF-Token'))) {
            return $this->error(403, 'invalid_csrf', 'Invalid or missing CSRF token.');
        }

        $title = trim($this->inputString($request, 'title'));
        $body = $this->inputString($request, 'body');
        $errors = $this->validateNote($title, $body);

        if ($errors !== []) {
            return $this->error(422, 'validation_failed', $this->flattenErrors($errors));
        }

        $id = $this->notes->create((int) $user['id'], $title, $body);
        $note = $this->notes->findForUser($id, (int) $user['id']);
        if ($note === null) {
            return $this->error(500, 'server_error', 'Could not load created note.');
        }

        return (new Response())->json(['data' => $this->noteJson($note)], 201);
    }

    /** @param array<string, string> $params */
    public function show(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->error(401, 'unauthenticated', 'Authentication required.');
        }

        $note = $this->findOwnedNote($params, (int) $user['id']);
        if ($note === null) {
            return $this->error(404, 'not_found', 'Note not found.');
        }

        return (new Response())->json(['data' => $this->noteJson($note)]);
    }

    /** @param array<string, string> $params */
    public function update(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->error(401, 'unauthenticated', 'Authentication required.');
        }

        if (!$this->csrf->validate($request->header('X-CSRF-Token'))) {
            return $this->error(403, 'invalid_csrf', 'Invalid or missing CSRF token.');
        }

        $note = $this->findOwnedNote($params, (int) $user['id']);
        if ($note === null) {
            return $this->error(404, 'not_found', 'Note not found.');
        }

        $title = trim($this->inputString($request, 'title'));
        $body = $this->inputString($request, 'body');
        $errors = $this->validateNote($title, $body);

        if ($errors !== []) {
            return $this->error(422, 'validation_failed', $this->flattenErrors($errors));
        }

        $this->notes->updateForUser((int) $note['id'], (int) $user['id'], $title, $body);
        $updated = $this->notes->findForUser((int) $note['id'], (int) $user['id']);
        if ($updated === null) {
            return $this->error(404, 'not_found', 'Note not found.');
        }

        return (new Response())->json(['data' => $this->noteJson($updated)]);
    }

    /** @param array<string, string> $params */
    public function destroy(Request $request, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->error(401, 'unauthenticated', 'Authentication required.');
        }

        if (!$this->csrf->validate($request->header('X-CSRF-Token'))) {
            return $this->error(403, 'invalid_csrf', 'Invalid or missing CSRF token.');
        }

        $note = $this->findOwnedNote($params, (int) $user['id']);
        if ($note === null) {
            return $this->error(404, 'not_found', 'Note not found.');
        }

        $deleted = $this->notes->deleteForUser((int) $note['id'], (int) $user['id']);
        if (!$deleted) {
            return $this->error(404, 'not_found', 'Note not found.');
        }

        $path = $note['attachment_path'] ?? null;
        if (is_string($path) && $path !== '') {
            $this->upload->delete($path);
        }

        return (new Response())->status(204);
    }

    /** @param array<string, string> $params */
    private function findOwnedNote(array $params, int $userId): ?array
    {
        $id = $params['id'] ?? '';
        if (!is_string($id) || !ctype_digit($id)) {
            return null;
        }

        return $this->notes->findForUser((int) $id, $userId);
    }

    private function inputString(Request $request, string $key): string
    {
        $value = $request->input($key, '');

        return is_string($value) ? $value : '';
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

    /** @param array<string, array<int, string>> $errors */
    private function flattenErrors(array $errors): string
    {
        $messages = [];
        foreach ($errors as $fieldErrors) {
            foreach ($fieldErrors as $message) {
                $messages[] = $message;
            }
        }

        return $messages === [] ? 'Validation failed.' : implode(' ', $messages);
    }

    /** @param array<string, mixed> $note */
    private function noteJson(array $note): array
    {
        $path = $note['attachment_path'] ?? null;
        $hasAttachment = is_string($path) && $path !== '';

        return [
            'id' => (int) $note['id'],
            'title' => (string) $note['title'],
            'body' => (string) $note['body'],
            'attachment' => $hasAttachment ? [
                'name' => (string) ($note['attachment_name'] ?? ''),
                'mime' => (string) ($note['attachment_mime'] ?? ''),
                'size' => (int) ($note['attachment_size'] ?? 0),
                'url' => '/notes/' . (int) $note['id'] . '/attachment',
            ] : null,
            'created_at' => (string) $note['created_at'],
            'updated_at' => (string) $note['updated_at'],
        ];
    }

    private function error(int $status, string $code, string $message): Response
    {
        return (new Response())->json([
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $status);
    }
}
