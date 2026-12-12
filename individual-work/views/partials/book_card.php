<?php
/**
 * Карточка одной книги для списков
 *
 * @var array $book Книга с полями genre_name и owner_name
 */
use App\Models\Book;
?>
<article class="card">
    <h3 class="card__title"><a href="/book?id=<?= (int) $book['id'] ?>"><?= e($book['title']) ?></a></h3>
    <p class="card__author"><?= e($book['author']) ?>, <?= (int) $book['year'] ?></p>
    <p class="card__tags">
        <span class="tag"><?= e($book['genre_name']) ?></span>
        <span class="tag"><?= e(Book::FORMATS[$book['format']] ?? $book['format']) ?></span>
        <?php if ($book['is_available']): ?>
            <span class="tag tag--green">Можно взять</span>
        <?php else: ?>
            <span class="tag tag--grey">Занята</span>
        <?php endif; ?>
    </p>
</article>
