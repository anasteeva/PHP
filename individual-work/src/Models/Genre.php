<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Модель жанра: запросы к таблице genres
 */
class Genre
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Возвращает все жанры по алфавиту
     *
     * @return array Список жанров
     */
    public function all(): array
    {
        return $this->db->query('SELECT id, name FROM genres ORDER BY name')->fetchAll();
    }

    /**
     * Возвращает жанры вместе с количеством книг в каждом
     *
     * @return array Список жанров с полем books_count
     */
    public function allWithBookCount(): array
    {
        return $this->db->query(
            'SELECT g.id, g.name, COUNT(b.id) AS books_count
             FROM genres g
             LEFT JOIN books b ON b.genre_id = g.id
             GROUP BY g.id
             ORDER BY g.name'
        )->fetchAll();
    }

    /**
     * Возвращает только id жанров, нужен для проверки выбранного значения
     *
     * @return array Список id
     */
    public function allIds(): array
    {
        return $this->db->query('SELECT id FROM genres')->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Проверяет, есть ли уже жанр с таким названием
     *
     * @param string $name Название
     * @param int|null $exceptId id жанра, который не нужно учитывать при редактировании
     * @return bool true, если название занято
     */
    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM genres WHERE name = ? AND id != ?');
        $stmt->execute([$name, $exceptId ?? 0]);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Добавляет новый жанр
     *
     * @param string $name Название
     * @return void
     */
    public function create(string $name): void
    {
        $stmt = $this->db->prepare('INSERT INTO genres (name) VALUES (?)');
        $stmt->execute([$name]);
    }

    /**
     * Переименовывает жанр
     *
     * @param int $id id жанра
     * @param string $name Новое название
     * @return void
     */
    public function update(int $id, string $name): void
    {
        $stmt = $this->db->prepare('UPDATE genres SET name = ? WHERE id = ?');
        $stmt->execute([$name, $id]);
    }

    /**
     * Удаляет жанр, если в нём нет книг
     *
     * @param int $id id жанра
     * @return bool true, если жанр удалён
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM books WHERE genre_id = ?');
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM genres WHERE id = ?');
        $stmt->execute([$id]);
        return true;
    }
}
