<?php
/**
 * Главная страница
 *
 * @var array $latestBooks Новые книги
 * @var array $genres Жанры с количеством книг
 * @var array $stats Общая статистика
 */
?>
<section class="hero">
    <h1>Книжная полка</h1>
    <p>Общий каталог книг, которыми пользователи готовы поделиться. Смотреть и искать книги можно без регистрации</p>
    <a href="/books" class="button">Перейти в каталог</a>
</section>

<section class="stats">
    <div class="stats__item"><b><?= (int) $stats['total'] ?></b>книг в каталоге</div>
    <div class="stats__item"><b><?= (int) $stats['available'] ?></b>можно взять сейчас</div>
    <div class="stats__item"><b><?= (int) $stats['authors'] ?></b>разных авторов</div>
</section>

<section>
    <h2>Новые книги</h2>
    <div class="grid">
        <?php foreach ($latestBooks as $book): ?>
            <?php require __DIR__ . '/partials/book_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <h2>Жанры</h2>
    <ul class="genres">
        <?php foreach ($genres as $genre): ?>
            <li>
                <a href="/books?genre_id=<?= (int) $genre['id'] ?>"><?= e($genre['name']) ?></a>
                <span class="muted">(<?= (int) $genre['books_count'] ?>)</span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
