<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Модель пользователя: все запросы к таблице users
 */
class User
{
    public const ROLES = ['user' => 'Пользователь', 'admin' => 'Администратор'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Ищет пользователя по id
     *
     * @param int $id Идентификатор пользователя
     * @return array|null Пользователь или null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, username, email, role, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Ищет пользователя по логину или email, нужен при входе
     * Возвращает вместе с хешем пароля
     *
     * @param string $login Логин или email
     * @return array|null Пользователь или null
     */
    public function findByLogin(string $login): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$login, $login]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Ищет пользователя по email
     *
     * @param string $email Email
     * @return array|null Пользователь или null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT id, username, email, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Проверяет, заняты ли логин или email
     *
     * @param string $username Логин
     * @param string $email Email
     * @return array Список занятых полей, например ['username']
     */
    public function findTakenFields(string $username, string $email): array
    {
        $taken = [];
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $taken[] = 'username';
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            $taken[] = 'email';
        }
        return $taken;
    }

    /**
     * Создаёт нового пользователя, пароль сохраняется только в виде хеша
     *
     * @param string $username Логин
     * @param string $email Email
     * @param string $password Пароль в открытом виде
     * @param string $role Роль user или admin
     * @return int id нового пользователя
     */
    public function create(string $username, string $email, string $password, string $role = 'user'): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Меняет пароль пользователя
     *
     * @param int $id id пользователя
     * @param string $password Новый пароль в открытом виде
     * @return void
     */
    public function updatePassword(int $id, string $password): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    /**
     * Возвращает всех пользователей с количеством их книг
     *
     * @return array Список пользователей
     */
    public function all(): array
    {
        return $this->db->query(
            'SELECT u.id, u.username, u.email, u.role, u.created_at, COUNT(b.id) AS books_count
             FROM users u
             LEFT JOIN books b ON b.user_id = u.id
             GROUP BY u.id
             ORDER BY u.id'
        )->fetchAll();
    }

    /**
     * Меняет роль пользователя
     *
     * @param int $id id пользователя
     * @param string $role Новая роль
     * @return void
     */
    public function updateRole(int $id, string $role): void
    {
        $stmt = $this->db->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$role, $id]);
    }

    /**
     * Удаляет пользователя вместе с его книгами
     *
     * @param int $id id пользователя
     * @return void
     */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
    }

    /**
     * Считает пользователей с определённой ролью
     *
     * @param string|null $role Роль или null для подсчёта всех
     * @return int Количество
     */
    public function count(?string $role = null): int
    {
        if ($role === null) {
            return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE role = ?');
        $stmt->execute([$role]);
        return (int) $stmt->fetchColumn();
    }
}
