<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/handler.php';

$id = (int) ($_GET['id'] ?? 0);
$book = getRecordById($id);

if ($book === null) {
    http_response_code(404);
    echo 'Книга не найдена';
    exit;
}

$errors = [];
$old = $book;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = handleBookForm($_POST, $id);
    $old = $_POST;

    if (!isset($old['tags']) || !is_array($old['tags'])) {
        $old['tags'] = [];
    }
}

render('edit', [
    'title' => 'Редактирование книги',
    'genres' => getAllGenres(),
    'tags' => TAGS,
    'errors' => $errors,
    'old' => $old,
    'formAction' => url('edit.php?id=' . $id),
    'formTitle' => 'Редактирование: ' . $book['title'],
    'buttonText' => 'Сохранить',
]);
