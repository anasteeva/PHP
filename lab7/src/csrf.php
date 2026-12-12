<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Возвращает CSRF токен из сессии, если его нет, создаёт новый
 *
 * @return string Токен
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Проверяет CSRF токен из формы, при ошибке останавливает скрипт
 *
 * @param array $post Данные из $_POST
 * @return void
 */
function checkCsrfToken(array $post): void
{
    $token = $post['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(getCsrfToken(), $token)) {
        http_response_code(403);
        echo 'Ошибка: неверный CSRF токен';
        exit;
    }
}
