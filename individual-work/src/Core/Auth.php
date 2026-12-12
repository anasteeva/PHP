<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Работа с сессией и текущим пользователем
 */
class Auth
{
    private static ?array $cachedUser = null;

    /**
     * Запускает сессию с безопасными настройками cookie
     *
     * @return void
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_set_cookie_params([
            'httponly' => true,   // cookie недоступна из JavaScript
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /**
     * Запоминает пользователя в сессии после успешного входа
     *
     * @param array $user Данные пользователя из базы
     * @return void
     */
    public static function login(array $user): void
    {
        // новый id сессии защищает от фиксации сессии
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::$cachedUser = null;
    }

    /**
     * Выход из аккаунта: очищает и удаляет сессию
     *
     * @return void
     */
    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        self::$cachedUser = null;
    }

    /**
     * Возвращает текущего пользователя
     * Данные каждый раз берутся из базы, поэтому смена роли сразу начинает действовать
     *
     * @return array|null Пользователь или null, если никто не вошёл
     */
    public static function user(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        if (self::$cachedUser === null) {
            self::$cachedUser = (new User())->findById((int) $_SESSION['user_id']);
            // пользователя могли удалить, пока он был в системе
            if (self::$cachedUser === null) {
                unset($_SESSION['user_id']);
            }
        }
        return self::$cachedUser;
    }

    /**
     * Проверяет, вошёл ли пользователь в систему
     *
     * @return bool true, если вошёл
     */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * Проверяет, является ли текущий пользователь администратором
     *
     * @return bool true для администратора
     */
    public static function isAdmin(): bool
    {
        return self::user() !== null && self::user()['role'] === 'admin';
    }

    /**
     * Пускает дальше только вошедших пользователей, остальных отправляет на вход
     *
     * @return void
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Сначала войдите в аккаунт'];
            header('Location: /login');
            exit;
        }
    }

    /**
     * Пускает дальше только администратора
     *
     * @return void
     */
    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            http_response_code(403);
            (new Controller())->render('errors/error', [
                'title' => 'Доступ запрещён',
                'code' => 403,
                'message' => 'Эта страница доступна только администратору',
            ]);
            exit;
        }
    }
}
