<?php

declare(strict_types=1);

require_once __DIR__ . '/validators.php';

/**
 * Валидация формы добавления книги
 */
class BookValidator
{
    /**
     * Очищенные данные формы
     *
     * @var array
     */
    private array $data;

    /**
     * Ошибки по полям
     *
     * @var array
     */
    private array $errors = [];

    /**
     * Правила проверки: поле => список валидаторов
     *
     * @var array<string, ValidatorInterface[]>
     */
    private array $rules;

    /**
     * @param array $post Данные из $_POST
     */
    public function __construct(array $post)
    {
        $this->data = [
            'title' => trim($post['title'] ?? ''),
            'author' => trim($post['author'] ?? ''),
            'genre' => $post['genre'] ?? '',
            'tags' => $post['tags'] ?? [],
            'rating' => $post['rating'] ?? '',
            'read_date' => $post['read_date'] ?? '',
            'review' => trim($post['review'] ?? ''),
        ];

        if (!is_array($this->data['tags'])) {
            $this->data['tags'] = [];
        }

        $this->rules = [
            'title' => [new RequiredValidator(), new LengthValidator(2, 100)],
            'author' => [new RequiredValidator(), new LengthValidator(2, 100)],
            'genre' => [new RequiredValidator(), new InListValidator(array_keys(GENRES))],
            'tags' => [new InListValidator(array_keys(TAGS))],
            'rating' => [new RequiredValidator(), new RangeValidator(1, 5)],
            'read_date' => [new RequiredValidator(), new DateValidator()],
            'review' => [new RequiredValidator(), new LengthValidator(10, 1000)],
        ];
    }

    /**
     * Проверяет все поля формы
     *
     * @return bool true, если ошибок нет
     */
    public function validate(): bool
    {
        $this->errors = [];

        foreach ($this->rules as $field => $validators) {
            foreach ($validators as $validator) {
                $error = $validator->validate($this->data[$field]);

                if ($error !== null) {
                    $this->errors[$field] = $error;
                    break;
                }
            }
        }

        return count($this->errors) === 0;
    }

    /**
     * Возвращает ошибки валидации
     *
     * @return array Ошибки по полям
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Возвращает очищенные данные формы
     *
     * @return array Данные формы
     */
    public function getData(): array
    {
        $data = $this->data;
        $data['rating'] = (int) $data['rating'];

        return $data;
    }
}
