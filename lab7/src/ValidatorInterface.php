<?php

declare(strict_types=1);

/**
 * Общий интерфейс для всех валидаторов
 */
interface ValidatorInterface
{
    /**
     * Проверяет значение поля
     *
     * @param mixed $value Значение поля
     * @return string|null Текст ошибки или null, если ошибки нет
     */
    public function validate(mixed $value): ?string;
}
