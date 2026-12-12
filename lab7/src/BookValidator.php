<?php

declare(strict_types=1);

require_once __DIR__ . '/validators.php';

/**
 * Валидация формы добавления и редактирования книги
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
     * @param array $genreIds Список допустимых id жанров
     */
    public function __construct(array $post, array $genreIds)
    {
        $this->data = [
            'title' => trim((string) ($post['title'] ?? '')),
            'author' => trim((string) ($post['author'] ?? '')),
            'genre_id' => (string) ($post['genre_id'] ?? ''),
            'tags' => $post['tags'] ?? [],
            'rating' => (string) ($post['rating'] ?? ''),
            'read_date' => (string) ($post['read_date'] ?? ''),
            'review' => trim((string) ($post['review'] ?? '')),
        ];

        if (!is_array($this->data['tags'])) {
            $this->data['tags'] = [];
        }

        $this->rules = [
            'title' => [new RequiredValidator(), new LengthValidator(2, 100)],
            'author' => [new RequiredValidator(), new LengthValidator(2, 100)],
            'genre_id' => [new RequiredValidator(), new InListValidator($genreIds)],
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
     * Возвращает данные формы
     *
     * @return array Данные формы
     */
    public function getData(): array
    {
        $data = $this->data;
        $data['genre_id'] = (int) $data['genre_id'];
        $data['rating'] = (int) $data['rating'];

        return $data;
    }
}
