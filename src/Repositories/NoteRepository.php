<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class NoteRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array{path: string, name: string, mime: string, size: int}|null $attachment */
    public function create(int $userId, string $title, string $body, ?array $attachment = null): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO notes
                (user_id, title, body, attachment_path, attachment_name, attachment_mime, attachment_size)
             VALUES
                (:user_id, :title, :body, :attachment_path, :attachment_name, :attachment_mime, :attachment_size)
             RETURNING id'
        );
        $stmt->execute([
            'user_id' => $userId,
            'title' => $title,
            'body' => $body,
            'attachment_path' => $attachment['path'] ?? null,
            'attachment_name' => $attachment['name'] ?? null,
            'attachment_mime' => $attachment['mime'] ?? null,
            'attachment_size' => $attachment['size'] ?? null,
        ]);

        return (int) $stmt->fetchColumn();
    }

    /** @return array<string, mixed>|null */
    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, title, body, attachment_path, attachment_name,
                    attachment_mime, attachment_size, created_at, updated_at
             FROM notes
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<int, array<string, mixed>> */
    public function listForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, title, body, attachment_path, attachment_name,
                    attachment_mime, attachment_size, created_at, updated_at
             FROM notes
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }


    /** @return array<int, array<string, mixed>> */
    public function searchForUser(int $userId, string $query, int $limit, int $offset): array
    {
        $params = ['user_id' => $userId];
        $where = self::searchClause($query, $params);
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $stmt = $this->pdo->prepare(
            "SELECT id, user_id, title, body, attachment_path, attachment_name,
                    attachment_mime, attachment_size, created_at, updated_at
             FROM notes
             WHERE user_id = :user_id{$where}
             ORDER BY created_at DESC, id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function countForUser(int $userId, string $query): int
    {
        $params = ['user_id' => $userId];
        $where = self::searchClause($query, $params);

        $stmt = $this->pdo->prepare(
            "SELECT count(*) FROM notes WHERE user_id = :user_id{$where}"
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, string> $params */
    private static function searchClause(string $query, array &$params): string
    {
        $query = trim($query);
        if ($query === '') {
            return '';
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
        $like = '%' . $escaped . '%';
        $params['search_title'] = $like;
        $params['search_body'] = $like;

        return " AND (title ILIKE :search_title ESCAPE '\\' OR body ILIKE :search_body ESCAPE '\\')";
    }

    /** @param array{path: string, name: string, mime: string, size: int}|null $attachment */
    public function updateForUser(
        int $id,
        int $userId,
        string $title,
        string $body,
        ?array $attachment = null
    ): bool {
        if ($attachment === null) {
            $stmt = $this->pdo->prepare(
                'UPDATE notes
                 SET title = :title, body = :body, updated_at = now()
                 WHERE id = :id AND user_id = :user_id'
            );
            $stmt->execute([
                'id' => $id,
                'user_id' => $userId,
                'title' => $title,
                'body' => $body,
            ]);

            return $stmt->rowCount() > 0;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE notes
             SET title = :title, body = :body,
                 attachment_path = :attachment_path, attachment_name = :attachment_name,
                 attachment_mime = :attachment_mime, attachment_size = :attachment_size,
                 updated_at = now()
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'title' => $title,
            'body' => $body,
            'attachment_path' => $attachment['path'],
            'attachment_name' => $attachment['name'],
            'attachment_mime' => $attachment['mime'],
            'attachment_size' => $attachment['size'],
        ]);

        return $stmt->rowCount() > 0;
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM notes WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);

        return $stmt->rowCount() > 0;
    }
}
