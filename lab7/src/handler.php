<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/BookValidator.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/view.php';

/**
 * Обрабатывает форму добавления или редактирования книги
 * Если данные верные, сохраняет книгу и перенаправляет на список
 *
 * @param array $post Данные из $_POST
 * @param int|null $id id книги для редактирования или null для новой книги
 * @return array Ошибки валидации
 */
function handleBookForm(array $post, ?int $id = null): array
{
    checkCsrfToken($post);

    $validator = new BookValidator($post, getGenreIds());

    if (!$validator->validate()) {
        return $validator->getErrors();
    }

    if ($id === null) {
        createRecord($validator->getData());
    } else {
        updateRecord($id, $validator->getData());
    }

    redirect('index.php');
    return [];
}

/**
 * Обрабатывает удаление книги
 *
 * @param array $post Данные из $_POST
 * @return void
 */
function handleDelete(array $post): void
{
    checkCsrfToken($post);

    deleteRecord((int) ($post['id'] ?? 0));

    redirect('index.php');
}
