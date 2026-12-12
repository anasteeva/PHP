<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Модель для восстановления пароля: хранит одноразовые токены
 */
class PasswordReset
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Создаёт токен для пользователя
     * В базе хранится только хеш токена, сам токен уходит в письме
     *
     * @param int $userId id пользователя
     * @param int $lifetimeMinutes Сколько минут действует токен
     * @return string Токен для ссылки
     */
    public function createToken(int $userId, int $lifetimeMinutes): string
    {
        // старые неиспользованные ссылки этого пользователя больше не нужны
        $stmt = $this->db->prepare('UPDATE password_resets SET used = 1 WHERE user_id = ?');
        $stmt->execute([$userId]);

        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + $lifetimeMinutes * 60);

        $stmt = $this->db->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)'
        );
        $stmt->execute([$userId, hash('sha256', $token), $expiresAt]);

        return $token;
    }

    /**
     * Ищет действующий токен: не использованный и не просроченный
     *
     * @param string $token Токен из ссылки
     * @return array|null Запись о сбросе или null
     */
    public function findValid(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used = 0 AND expires_at > ?'
        );
        $stmt->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Помечает токен использованным, чтобы ссылка сработала только один раз
     *
     * @param int $id id записи
     * @return void
     */
    public function markUsed(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE password_resets SET used = 1 WHERE id = ?');
        $stmt->execute([$id]);
    }
}
