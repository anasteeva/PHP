<?php
/**
 * Каталог с формой поиска
 *
 * @var array $books Найденные книги
 * @var array $genres Все жанры
 * @var array $filters Текущие параметры поиска
 */
use App\Models\Book;
?>
<h1>Каталог книг</h1>

<form action="/books" method="get" class="search-form">
    <div class="field">
        <label for="query">Название или автор</label>
        <input type="search" id="query" name="query" maxlength="100" value="<?= e($filters['query']) ?>" placeholder="Например, Булгаков">
    </div>
    <div class="field">
        <label for="genre_id">Жанр</label>
        <select id="genre_id" name="genre_id">
            <option value="">Все жанры</option>
            <?php foreach ($genres as $genre): ?>
                <option value="<?= (int) $genre['id'] ?>" <?= $filters['genre_id'] === (int) $genre['id'] ? 'selected' : '' ?>>
                    <?= e($genre['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="format">Формат</label>
        <select id="format" name="format">
            <option value="">Любой</option>
            <?php foreach (Book::FORMATS as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['format'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field field--small">
        <label for="year_from">Год с</label>
        <input type="number" id="year_from" name="year_from" min="1450" max="<?= date('Y') ?>" value="<?= e($filters['year_from'] ?? '') ?>">
    </div>
    <div class="field field--small">
        <label for="year_to">по</label>
        <input type="number" id="year_to" name="year_to" min="1450" max="<?= date('Y') ?>" value="<?= e($filters['year_to'] ?? '') ?>">
    </div>
    <label class="checkbox">
        <input type="checkbox" name="only_available" <?= $filters['only_available'] ? 'checked' : '' ?>>
        Только доступные
    </label>
    <div class="search-form__buttons">
        <button type="submit" class="button">Найти</button>
        <a href="/books" class="button button--light">Сбросить</a>
    </div>
</form>

<p class="muted">Найдено книг: <?= count($books) ?></p>

<?php if ($books === []): ?>
    <p>По вашему запросу ничего не найдено, попробуйте изменить условия поиска</p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($books as $book): ?>
            <?php require __DIR__ . '/../partials/book_card.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
