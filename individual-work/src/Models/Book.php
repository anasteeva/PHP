<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Модель книги: запросы к таблице books
 */
class Book
{
    public const FORMATS = [
        'paper' => 'Бумажная',
        'ebook' => 'Электронная',
        'audio' => 'Аудиокнига',
    ];

    // общая часть запроса, чтобы сразу получать название жанра и имя владельца
    private const SELECT_WITH_JOINS =
        'SELECT b.*, g.name AS genre_name, u.username AS owner_name
         FROM books b
         JOIN genres g ON g.id = b.genre_id
         JOIN users u ON u.id = b.user_id';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Возвращает последние добавленные книги
     *
     * @param int $limit Сколько книг вернуть
     * @return array Список книг
     */
    public function latest(int $limit): array
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_JOINS . ' ORDER BY b.id DESC LIMIT ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ищет одну книгу по id
     *
     * @param int $id id книги
     * @return array|null Книга или null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_JOINS . ' WHERE b.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Поиск книг по нескольким условиям
     * Условия добавляются в запрос только если они заполнены
     *
     * @param array $filters Ключи: query, genre_id, format, year_from, year_to, only_available
     * @return array Найденные книги
     */
    public function search(array $filters): array
    {
        $conditions = [];
        $params = [];

        if ($filters['query'] !== '') {
            // поиск без учёта регистра: и текст в базе, и запрос переводим в нижний регистр
            $conditions[] = '(lower_utf8(b.title) LIKE :query OR lower_utf8(b.author) LIKE :query)';
            $params['query'] = '%' . mb_strtolower($filters['query']) . '%';
        }
        if ($filters['genre_id'] !== null) {
            $conditions[] = 'b.genre_id = :genre_id';
            $params['genre_id'] = $filters['genre_id'];
        }
        if ($filters['format'] !== '') {
            $conditions[] = 'b.format = :format';
            $params['format'] = $filters['format'];
        }
        if ($filters['year_from'] !== null) {
            $conditions[] = 'b.year >= :year_from';
            $params['year_from'] = $filters['year_from'];
        }
        if ($filters['year_to'] !== null) {
            $conditions[] = 'b.year <= :year_to';
            $params['year_to'] = $filters['year_to'];
        }
        if ($filters['only_available']) {
            $conditions[] = 'b.is_available = 1';
        }

        $sql = self::SELECT_WITH_JOINS;
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY b.title';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Возвращает книги одного пользователя
     *
     * @param int $userId id владельца
     * @return array Список книг
     */
    public function byUser(int $userId): array
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_JOINS . ' WHERE b.user_id = ? ORDER BY b.id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Возвращает все книги для админ панели
     *
     * @return array Список книг
     */
    public function all(): array
    {
        return $this->db->query(self::SELECT_WITH_JOINS . ' ORDER BY b.id DESC')->fetchAll();
    }

    /**
     * Добавляет книгу
     *
     * @param array $data Проверенные данные книги
     * @param int $userId id пользователя, который добавил книгу
     * @return int id новой книги
     */
    public function create(array $data, int $userId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO books (title, author, genre_id, year, format, description, is_available, user_id)
             VALUES (:title, :author, :genre_id, :year, :format, :description, :is_available, :user_id)'
        );
        $stmt->execute($data + ['user_id' => $userId]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Обновляет данные книги
     *
     * @param int $id id книги
     * @param array $data Проверенные данные книги
     * @return void
     */
    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE books SET title = :title, author = :author, genre_id = :genre_id, year = :year,
             format = :format, description = :description, is_available = :is_available
             WHERE id = :id'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    /**
     * Удаляет книгу
     *
     * @param int $id id книги
     * @return void
     */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM books WHERE id = ?');
        $stmt->execute([$id]);
    }

    /**
     * Короткая статистика для главной страницы и админ панели
     *
     * @return array Ключи total, available, authors
     */
    public function stats(): array
    {
        return $this->db->query(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(is_available), 0) AS available,
                    COUNT(DISTINCT author) AS authors
             FROM books'
        )->fetch();
    }
}
