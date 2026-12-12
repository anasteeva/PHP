<?php

declare(strict_types=1);

require_once __DIR__ . '/ValidatorInterface.php';

/**
 * Проверяет, что поле заполнено
 */
class RequiredValidator implements ValidatorInterface
{
    /**
     * @param mixed $value Значение поля
     * @return string|null Текст ошибки или null
     */
    public function validate(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return 'Поле обязательно для заполнения';
        }

        return null;
    }
}

/**
 * Проверяет длину строки
 */
class LengthValidator implements ValidatorInterface
{
    /**
     * @param int $min Минимальная длина
     * @param int $max Максимальная длина
     */
    public function __construct(
        private int $min,
        private int $max
    ) {
    }

    /**
     * @param mixed $value Значение поля
     * @return string|null Текст ошибки или null
     */
    public function validate(mixed $value): ?string
    {
        $length = mb_strlen((string) $value);

        if ($length < $this->min || $length > $this->max) {
            return "Длина должна быть от {$this->min} до {$this->max} символов";
        }

        return null;
    }
}

/**
 * Проверяет дату в формате YYYY-MM-DD, дата не может быть в будущем
 */
class DateValidator implements ValidatorInterface
{
    /**
     * @param mixed $value Значение поля
     * @return string|null Текст ошибки или null
     */
    public function validate(mixed $value): ?string
    {
        $date = DateTime::createFromFormat('Y-m-d', (string) $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return 'Неверный формат даты';
        }

        if ($value > date('Y-m-d')) {
            return 'Дата не может быть в будущем';
        }

        return null;
    }
}

/**
 * Проверяет, что значение есть в списке разрешённых
 * Подходит и для одного значения (select, radio), и для массива (checkbox)
 */
class InListValidator implements ValidatorInterface
{
    /**
     * @param array $allowed Разрешённые значения
     */
    public function __construct(
        private array $allowed
    ) {
    }

    /**
     * @param mixed $value Значение поля
     * @return string|null Текст ошибки или null
     */
    public function validate(mixed $value): ?string
    {
        $values = is_array($value) ? $value : [$value];

        foreach ($values as $item) {
            if (!in_array((string) $item, $this->allowed, true)) {
                return 'Выбрано недопустимое значение';
            }
        }

        return null;
    }
}

/**
 * Проверяет, что число находится в диапазоне
 */
class RangeValidator implements ValidatorInterface
{
    /**
     * @param int $min Минимальное значение
     * @param int $max Максимальное значение
     */
    public function __construct(
        private int $min,
        private int $max
    ) {
    }

    /**
     * @param mixed $value Значение поля
     * @return string|null Текст ошибки или null
     */
    public function validate(mixed $value): ?string
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            return 'Значение должно быть целым числом';
        }

        if ((int) $value < $this->min || (int) $value > $this->max) {
            return "Значение должно быть от {$this->min} до {$this->max}";
        }

        return null;
    }
}
