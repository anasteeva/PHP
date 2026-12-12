<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Проверка данных из форм на стороне сервера
 * Каждый метод добавляет ошибку для поля, если проверка не прошла
 */
class Validator
{
    private array $errors = [];

    /**
     * @param array $data Данные формы, обычно $_POST
     */
    public function __construct(private array $data)
    {
    }

    /**
     * Возвращает значение поля без пробелов по краям
     *
     * @param string $field Имя поля
     * @return string Значение или пустая строка
     */
    public function value(string $field): string
    {
        $value = $this->data[$field] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    /**
     * Поле обязательно должно быть заполнено
     *
     * @param string $field Имя поля
     * @param string $label Название поля для сообщения
     * @return self
     */
    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            $this->addError($field, "Поле «{$label}» обязательно для заполнения");
        }
        return $this;
    }

    /**
     * Длина текста должна быть в заданных границах
     *
     * @param string $field Имя поля
     * @param string $label Название поля
     * @param int $min Минимальная длина
     * @param int $max Максимальная длина
     * @return self
     */
    public function length(string $field, string $label, int $min, int $max): self
    {
        $length = mb_strlen($this->value($field));
        if ($length > 0 && ($length < $min || $length > $max)) {
            $this->addError($field, "Поле «{$label}» должно содержать от {$min} до {$max} символов");
        }
        return $this;
    }

    /**
     * Значение должно совпадать с регулярным выражением
     *
     * @param string $field Имя поля
     * @param string $pattern Регулярное выражение
     * @param string $message Текст ошибки
     * @return self
     */
    public function pattern(string $field, string $pattern, string $message): self
    {
        $value = $this->value($field);
        if ($value !== '' && !preg_match($pattern, $value)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /**
     * Значение должно быть корректным email
     *
     * @param string $field Имя поля
     * @return self
     */
    public function email(string $field): self
    {
        $value = $this->value($field);
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, 'Введите корректный email, например name@mail.com');
        }
        return $this;
    }

    /**
     * Значение должно быть целым числом в заданном диапазоне
     *
     * @param string $field Имя поля
     * @param string $label Название поля
     * @param int $min Минимум
     * @param int $max Максимум
     * @return self
     */
    public function integerBetween(string $field, string $label, int $min, int $max): self
    {
        $value = $this->value($field);
        $options = ['options' => ['min_range' => $min, 'max_range' => $max]];
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_INT, $options) === false) {
            $this->addError($field, "Поле «{$label}» должно быть числом от {$min} до {$max}");
        }
        return $this;
    }

    /**
     * Значение должно быть одним из разрешённых вариантов
     * Нужно для select и radio, чтобы нельзя было подменить значение в коде страницы
     *
     * @param string $field Имя поля
     * @param string $label Название поля
     * @param array $allowed Список разрешённых значений
     * @return self
     */
    public function in(string $field, string $label, array $allowed): self
    {
        $value = $this->value($field);
        if ($value !== '' && !in_array($value, array_map('strval', $allowed), true)) {
            $this->addError($field, "Выберите значение поля «{$label}» из списка");
        }
        return $this;
    }

    /**
     * Два поля должны совпадать, например пароль и его повтор
     *
     * @param string $field Имя поля
     * @param string $otherField Имя второго поля
     * @param string $message Текст ошибки
     * @return self
     */
    public function same(string $field, string $otherField, string $message): self
    {
        if ($this->value($field) !== $this->value($otherField)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /**
     * Добавляет ошибку вручную, например если логин уже занят
     *
     * @param string $field Имя поля
     * @param string $message Текст ошибки
     * @return void
     */
    public function addError(string $field, string $message): void
    {
        // показываем только первую ошибку для каждого поля
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    /**
     * @return bool true, если ошибок нет
     */
    public function passes(): bool
    {
        return $this->errors === [];
    }

    /**
     * @return array Ошибки в формате имя поля => текст
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
