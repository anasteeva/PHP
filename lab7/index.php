<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/handler.php';

$errors = [];
$old = ['tags' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete') {
        handleDelete($_POST);
    }

    $errors = handleBookForm($_POST);
    $old = $_POST;

    if (!isset($old['tags']) || !is_array($old['tags'])) {
        $old['tags'] = [];
    }
}

$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'desc';
$search = trim((string) ($_GET['q'] ?? ''));

if (!array_key_exists($sort, SORT_FIELDS)) {
    $sort = 'created_at';
}

if ($order !== 'asc' && $order !== 'desc') {
    $order = 'desc';
}

if ($search !== '') {
    $books = searchRecords($search);
} else {
    $books = getAllRecords($sort, $order);
}

render('list', [
    'title' => 'Дневник чтения',
    'books' => $books,
    'genres' => getAllGenres(),
    'tags' => TAGS,
    'sortFields' => SORT_FIELDS,
    'sort' => $sort,
    'order' => $order,
    'search' => $search,
    'errors' => $errors,
    'old' => $old,
    'formAction' => url('index.php'),
    'formTitle' => 'Добавить книгу',
    'buttonText' => 'Добавить',
]);
