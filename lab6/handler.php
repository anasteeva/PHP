<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/src/BookValidator.php';

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validator = new BookValidator($_POST);

    if ($validator->validate()) {
        $book = $validator->getData();
        $book['created_at'] = date('Y-m-d H:i:s');

        saveBook($book);

        header('Location: index.php?success=1');
        exit;
    }

    $errors = $validator->getErrors();
    $old = $_POST;
}
