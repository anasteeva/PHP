<?php
/**
 * Таблица всех книг для администратора
 *
 * @var array $books Книги
 * @var array $formats Названия форматов
 */
use App\Core\Csrf;
?>
<h1>Все книги</h1>
<p><a href="/admin" class="muted">&larr; Админ панель</a> &nbsp; <a href="/books/create" class="button">+ Добавить книгу</a></p>

<div class="table-wrap">
<table class="table">
    <thead>
    <tr><th>ID</th><th>Название</th><th>Автор</th><th>Жанр</th><th>Год</th><th>Формат</th><th>Владелец</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($books as $book): ?>
        <tr>
            <td><?= (int) $book['id'] ?></td>
            <td><a href="/book?id=<?= (int) $book['id'] ?>"><?= e($book['title']) ?></a></td>
            <td><?= e($book['author']) ?></td>
            <td><?= e($book['genre_name']) ?></td>
            <td><?= (int) $book['year'] ?></td>
            <td><?= e($formats[$book['format']] ?? $book['format']) ?></td>
            <td><?= e($book['owner_name']) ?></td>
            <td class="nowrap">
                <a href="/books/edit?id=<?= (int) $book['id'] ?>" class="button button--small">Изменить</a>
                <form action="/books/delete" method="post" class="inline-form" data-confirm="Удалить книгу?">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                    <button type="submit" class="button button--small button--danger">Удалить</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
