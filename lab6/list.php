<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'desc';

if (!array_key_exists($sort, SORT_FIELDS)) {
    $sort = 'created_at';
}

if ($order !== 'asc' && $order !== 'desc') {
    $order = 'desc';
}

$books = sortBooks(loadBooks(), $sort, $order);

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Все книги</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <h1>Дневник чтения</h1>
    <nav>
        <a href="index.php">Добавить книгу</a> |
        <a href="list.php">Все книги</a>
    </nav>
</header>

<main class="wide">
    <form action="list.php" method="GET" class="sort-form">
        <label for="sort">Сортировать по</label>
        <select id="sort" name="sort">
            <?php foreach (SORT_FIELDS as $key => $name): ?>
                <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="order">
            <option value="asc" <?= $order === 'asc' ? 'selected' : '' ?>>по возрастанию</option>
            <option value="desc" <?= $order === 'desc' ? 'selected' : '' ?>>по убыванию</option>
        </select>

        <button type="submit">Применить</button>
    </form>

    <?php if (count($books) === 0): ?>
        <p>Пока нет ни одной книги</p>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>ID</th>
                <th>Название</th>
                <th>Автор</th>
                <th>Жанр</th>
                <th>Метки</th>
                <th>Оценка</th>
                <th>Дата прочтения</th>
                <th>Отзыв</th>
                <th>Добавлено</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($books as $book): ?>
                <tr>
                    <td><?= e((string) $book['id']) ?></td>
                    <td><?= e($book['title']) ?></td>
                    <td><?= e($book['author']) ?></td>
                    <td><?= e(GENRES[$book['genre']] ?? $book['genre']) ?></td>
                    <td><?= e(tagsToString($book['tags'])) ?></td>
                    <td><?= e((string) $book['rating']) ?></td>
                    <td><?= e($book['read_date']) ?></td>
                    <td><?= nl2br(e($book['review'])) ?></td>
                    <td><?= e($book['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>

<footer>
    USM &copy; 2026
</footer>

</body>
</html>
