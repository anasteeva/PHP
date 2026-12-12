<?php
/**
 * Книги текущего пользователя
 *
 * @var array $books Книги пользователя
 */
?>
<h1>Мои книги</h1>
<p><a href="/books/create" class="button">+ Добавить книгу</a></p>

<?php if ($books === []): ?>
    <p>Вы ещё не добавили ни одной книги</p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($books as $book): ?>
            <?php require __DIR__ . '/../partials/book_card.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
