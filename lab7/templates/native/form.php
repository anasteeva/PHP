<?php if (count($errors) > 0): ?>
    <p class="error-box">Форма заполнена с ошибками</p>
<?php endif; ?>

<form action="<?= htmlspecialchars($formAction) ?>" method="POST" class="book-form">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

    <div class="field">
        <label for="title">Название</label>
        <input type="text" id="title" name="title" required minlength="2" maxlength="100"
               value="<?= htmlspecialchars($old['title'] ?? '') ?>">
        <?php if (isset($errors['title'])): ?>
            <span class="error"><?= htmlspecialchars($errors['title']) ?></span>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="author">Автор</label>
        <input type="text" id="author" name="author" required minlength="2" maxlength="100"
               value="<?= htmlspecialchars($old['author'] ?? '') ?>">
        <?php if (isset($errors['author'])): ?>
            <span class="error"><?= htmlspecialchars($errors['author']) ?></span>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="genre_id">Жанр</label>
        <select id="genre_id" name="genre_id" required>
            <option value="">Выберите жанр</option>
            <?php foreach ($genres as $genre): ?>
                <option value="<?= (int) $genre['id'] ?>"
                    <?= (string) $genre['id'] === (string) ($old['genre_id'] ?? '') ? 'selected' : '' ?>>
                    <?= htmlspecialchars($genre['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['genre_id'])): ?>
            <span class="error"><?= htmlspecialchars($errors['genre_id']) ?></span>
        <?php endif; ?>
    </div>

    <div class="field">
        <span class="label">Метки</span>
        <?php foreach ($tags as $key => $name): ?>
            <label class="inline">
                <input type="checkbox" name="tags[]" value="<?= htmlspecialchars($key) ?>"
                    <?= in_array($key, $old['tags']) ? 'checked' : '' ?>>
                <?= htmlspecialchars($name) ?>
            </label>
        <?php endforeach; ?>
        <?php if (isset($errors['tags'])): ?>
            <span class="error"><?= htmlspecialchars($errors['tags']) ?></span>
        <?php endif; ?>
    </div>

    <div class="field">
        <span class="label">Оценка</span>
        <?php for ($i = 1; $i <= 5; $i++): ?>
            <label class="inline">
                <input type="radio" name="rating" value="<?= $i ?>" required
                    <?= (string) ($old['rating'] ?? '') === (string) $i ? 'checked' : '' ?>>
                <?= $i ?>
            </label>
        <?php endfor; ?>
        <?php if (isset($errors['rating'])): ?>
            <span class="error"><?= htmlspecialchars($errors['rating']) ?></span>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="read_date">Дата прочтения</label>
        <input type="date" id="read_date" name="read_date" required max="<?= date('Y-m-d') ?>"
               value="<?= htmlspecialchars($old['read_date'] ?? '') ?>">
        <?php if (isset($errors['read_date'])): ?>
            <span class="error"><?= htmlspecialchars($errors['read_date']) ?></span>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="review">Отзыв</label>
        <textarea id="review" name="review" rows="5" required minlength="10" maxlength="1000"><?= htmlspecialchars($old['review'] ?? '') ?></textarea>
        <?php if (isset($errors['review'])): ?>
            <span class="error"><?= htmlspecialchars($errors['review']) ?></span>
        <?php endif; ?>
    </div>

    <button type="submit"><?= htmlspecialchars($buttonText) ?></button>
</form>
