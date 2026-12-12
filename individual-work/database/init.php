<?php

declare(strict_types=1);

/**
 * Создаёт таблицы и заполняет базу начальными данными
 * Можно запустить вручную командой php database/init.php
 * или он запустится сам при первом открытии сайта
 */

$config = require __DIR__ . '/../config/config.php';

if (!is_dir(dirname($config['db_path']))) {
    mkdir(dirname($config['db_path']), 0777, true);
}

$pdo = new PDO('sqlite:' . $config['db_path']);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));

// если пользователи уже есть, значит база заполнена раньше
$usersCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($usersCount > 0) {
    return;
}

$addUser = $pdo->prepare(
    'INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)'
);
$addUser->execute(['admin', 'admin@example.com', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
$addUser->execute(['reader', 'reader@example.com', password_hash('reader123', PASSWORD_DEFAULT), 'user']);

$genres = ['Роман', 'Фэнтези', 'Детектив', 'Классика', 'Научпоп', 'Фантастика', 'Поэзия'];
$addGenre = $pdo->prepare('INSERT INTO genres (name) VALUES (?)');
foreach ($genres as $genre) {
    $addGenre->execute([$genre]);
}

// genre_id и user_id соответствуют порядку вставки выше
$books = [
    ['Мастер и Маргарита', 'Михаил Булгаков', 1, 1967, 'paper', 'Роман о визите дьявола в Москву 1930-х годов', 1, 1],
    ['Преступление и наказание', 'Фёдор Достоевский', 4, 1866, 'ebook', 'История студента Раскольникова и его внутренней борьбы', 1, 1],
    ['Пикник на обочине', 'Аркадий и Борис Стругацкие', 6, 1972, 'paper', 'Повесть о сталкерах и загадочной Зоне', 0, 2],
    ['Дюна', 'Фрэнк Герберт', 6, 1965, 'audio', 'Эпическая история о пустынной планете Арракис', 1, 2],
    ['Убийство в Восточном экспрессе', 'Агата Кристи', 3, 1934, 'paper', 'Эркюль Пуаро расследует убийство в поезде', 1, 1],
    ['Собака Баскервилей', 'Артур Конан Дойл', 3, 1902, 'ebook', 'Шерлок Холмс и легенда о призрачной собаке', 1, 2],
    ['Стихотворения', 'Анна Ахматова', 7, 1940, 'paper', 'Сборник лирических стихотворений', 0, 1],
    ['Краткая история времени', 'Стивен Хокинг', 5, 1988, 'ebook', 'Популярное объяснение устройства Вселенной', 1, 2],
    ['Хоббит', 'Джон Толкин', 2, 1937, 'paper', 'Путешествие Бильбо Бэггинса к Одинокой горе', 1, 1],
];
$addBook = $pdo->prepare(
    'INSERT INTO books (title, author, genre_id, year, format, description, is_available, user_id)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($books as $book) {
    $addBook->execute($book);
}

if (PHP_SAPI === 'cli') {
    echo "База данных создана: {$config['db_path']}" . PHP_EOL;
}
