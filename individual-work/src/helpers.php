<?php

declare(strict_types=1);

/**
 * Экранирует текст перед выводом в HTML, чтобы нельзя было внедрить скрипт
 *
 * @param mixed $value Любое значение для вывода
 * @return string Безопасная строка
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Возвращает значение из массива старых данных формы
 *
 * @param array $data Данные, которые пользователь уже ввёл
 * @param string $key Имя поля
 * @param string $default Значение по умолчанию
 * @return string Значение поля
 */
function old(array $data, string $key, string $default = ''): string
{
    return isset($data[$key]) ? (string) $data[$key] : $default;
}
