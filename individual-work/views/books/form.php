<?php
/**
 * Форма добавления и редактирования книги
 *
 * @var string $title Заголовок
 * @var string $action Куда отправлять форму
 * @var array $old Значения полей
 * @var array $errors Ошибки проверки на сервере
 * @var array $genres Жанры для выпадающего списка
 * @var array $formats Форматы для переключателей
 */
use App\Core\Csrf;

// при первом открытии формы добавления книга по умолчанию доступна
$isAvailable = $old === [] ? true : !empty($old['is_available']);
$selectedFormat = old($old, 'format', 'paper');
?>
<h1><?= e($title) ?></h1>

<?php if ($errors !== []): ?>
    <div class="alert alert--error">Форма заполнена с ошибками, исправьте отмеченные поля</div>
<?php endif; ?>

<form action="<?= e($action) ?>" method="post" class="form" novalidate data-validate>
    <?= Csrf::field() ?>

    <div class="field">
        <label for="title">Название *</label>
        <input type="text" id="title" name="title" required minlength="2" maxlength="150"
               value="<?= e(old($old, 'title')) ?>">
        <span class="field__error"><?= e($errors['title'] ?? '') ?></span>
    </div>

    <div class="field">
        <label for="author">Автор *</label>
        <input type="text" id="author" name="author" required minlength="2" maxlength="100"
               pattern="[A-Za-zА-Яа-яЁё\s.\-]+" data-pattern-message="Только буквы, пробелы, точки и дефисы"
               value="<?= e(old($old, 'author')) ?>">
        <span class="field__error"><?= e($errors['author'] ?? '') ?></span>
    </div>

    <div class="field">
        <label for="genre_id">Жанр *</label>
        <select id="genre_id" name="genre_id" required>
            <option value="">Выберите жанр</option>
            <?php foreach ($genres as $genre): ?>
                <option value="<?= (int) $genre['id'] ?>" <?= old($old, 'genre_id') === (string) $genre['id'] ? 'selected' : '' ?>>
                    <?= e($genre['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="field__error"><?= e($errors['genre_id'] ?? '') ?></span>
    </div>

    <div class="field">
        <label for="year">Год издания *</label>
        <input type="number" id="year" name="year" required min="1450" max="<?= date('Y') ?>"
               value="<?= e(old($old, 'year')) ?>">
        <span class="field__error"><?= e($errors['year'] ?? '') ?></span>
    </div>

    <fieldset class="field">
        <legend>Формат *</legend>
        <?php foreach ($formats as $value => $label): ?>
            <label class="radio">
                <input type="radio" name="format" value="<?= e($value) ?>" required <?= $selectedFormat === $value ? 'checked' : '' ?>>
                <?= e($label) ?>
            </label>
        <?php endforeach; ?>
        <span class="field__error"><?= e($errors['format'] ?? '') ?></span>
    </fieldset>

    <div class="field">
        <label for="description">Описание *</label>
        <textarea id="description" name="description" rows="5" required minlength="10" maxlength="1000"><?= e(old($old, 'description')) ?></textarea>
        <span class="field__error"><?= e($errors['description'] ?? '') ?></span>
    </div>

    <label class="checkbox">
        <input type="checkbox" name="is_available" <?= $isAvailable ? 'checked' : '' ?>>
        Книгу можно взять почитать
    </label>

    <button type="submit" class="button">Сохранить</button>
</form>
