<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Защита форм от CSRF атак с помощью секретного токена в сессии
 */
class Csrf
{
    /**
     * Возвращает токен текущей сессии, при необходимости создаёт его
     *
     * @return string Токен
     */
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Возвращает скрытое поле с токеном для вставки в форму
     *
     * @return string HTML код поля
     */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::token() . '">';
    }

    /**
     * Сравнивает присланный токен с токеном из сессии
     *
     * @param string|null $token Токен из формы
     * @return bool true, если токены совпали
     */
    public static function isValid(?string $token): bool
    {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
