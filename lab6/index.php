<?php

declare(strict_types=1);

require_once __DIR__ . '/handler.php';

$oldTags = $old['tags'] ?? [];
if (!is_array($oldTags)) {
    $oldTags = [];
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Дневник чтения</title>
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

<main>
    <?php if (isset($_GET['success'])): ?>
        <p class="success">Книга успешно добавлена</p>
    <?php endif; ?>

    <?php if (count($errors) > 0): ?>
        <p class="error-box">Форма заполнена с ошибками</p>
    <?php endif; ?>

    <form action="index.php" method="POST">
        <div class="field">
            <label for="title">Название</label>
            <input type="text" id="title" name="title" required minlength="2" maxlength="100"
                   value="<?= e($old['title'] ?? '') ?>">
            <?php if (isset($errors['title'])): ?>
                <span class="error"><?= e($errors['title']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="author">Автор</label>
            <input type="text" id="author" name="author" required minlength="2" maxlength="100"
                   value="<?= e($old['author'] ?? '') ?>">
            <?php if (isset($errors['author'])): ?>
                <span class="error"><?= e($errors['author']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="genre">Жанр</label>
            <select id="genre" name="genre" required>
                <option value="">Выберите жанр</option>
                <?php foreach (GENRES as $key => $name): ?>
                    <option value="<?= e($key) ?>" <?= ($old['genre'] ?? '') === $key ? 'selected' : '' ?>>
                        <?= e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['genre'])): ?>
                <span class="error"><?= e($errors['genre']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <span class="label">Метки</span>
            <?php foreach (TAGS as $key => $name): ?>
                <label class="inline">
                    <input type="checkbox" name="tags[]" value="<?= e($key) ?>"
                        <?= in_array($key, $oldTags, true) ? 'checked' : '' ?>>
                    <?= e($name) ?>
                </label>
            <?php endforeach; ?>
            <?php if (isset($errors['tags'])): ?>
                <span class="error"><?= e($errors['tags']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <span class="label">Оценка</span>
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <label class="inline">
                    <input type="radio" name="rating" value="<?= $i ?>" required
                        <?= ($old['rating'] ?? '') === (string) $i ? 'checked' : '' ?>>
                    <?= $i ?>
                </label>
            <?php endfor; ?>
            <?php if (isset($errors['rating'])): ?>
                <span class="error"><?= e($errors['rating']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="read_date">Дата прочтения</label>
            <input type="date" id="read_date" name="read_date" required max="<?= date('Y-m-d') ?>"
                   value="<?= e($old['read_date'] ?? '') ?>">
            <?php if (isset($errors['read_date'])): ?>
                <span class="error"><?= e($errors['read_date']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="review">Отзыв</label>
            <textarea id="review" name="review" rows="5" required minlength="10" maxlength="1000"><?= e($old['review'] ?? '') ?></textarea>
            <?php if (isset($errors['review'])): ?>
                <span class="error"><?= e($errors['review']) ?></span>
            <?php endif; ?>
        </div>

        <button type="submit">Сохранить</button>
    </form>
</main>

<footer>
    USM &copy; 2026
</footer>

</body>
</html>
