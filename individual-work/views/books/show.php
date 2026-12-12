<?php
/**
 * Страница одной книги
 *
 * @var array $book Книга
 * @var array|null $currentUser Вошедший пользователь
 */
use App\Core\Csrf;
use App\Models\Book;

$canEdit = $currentUser && ((int) $currentUser['id'] === (int) $book['user_id'] || $currentUser['role'] === 'admin');
?>
<a href="/books" class="muted">&larr; Назад в каталог</a>

<article class="book">
    <h1><?= e($book['title']) ?></h1>
    <table class="details">
        <tr><th>Автор</th><td><?= e($book['author']) ?></td></tr>
        <tr><th>Жанр</th><td><?= e($book['genre_name']) ?></td></tr>
        <tr><th>Год издания</th><td><?= (int) $book['year'] ?></td></tr>
        <tr><th>Формат</th><td><?= e(Book::FORMATS[$book['format']] ?? $book['format']) ?></td></tr>
        <tr><th>Наличие</th><td><?= $book['is_available'] ? 'Можно взять' : 'Сейчас занята' ?></td></tr>
        <tr><th>Добавил(а)</th><td><?= e($book['owner_name']) ?></td></tr>
    </table>
    <h2>Описание</h2>
    <p><?= nl2br(e($book['description'])) ?></p>

    <?php if ($canEdit): ?>
        <div class="actions">
            <a href="/books/edit?id=<?= (int) $book['id'] ?>" class="button">Редактировать</a>
            <form action="/books/delete" method="post" data-confirm="Удалить эту книгу?">
                <?= Csrf::field() ?>
                <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                <button type="submit" class="button button--danger">Удалить</button>
            </form>
        </div>
    <?php endif; ?>
</article>
