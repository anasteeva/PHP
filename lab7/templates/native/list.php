<form action="index.php" method="GET" class="sort-form">
    <input type="hidden" name="engine" value="native">

    <input type="text" name="q" placeholder="Поиск по названию, автору, отзыву"
           value="<?= htmlspecialchars($search) ?>" class="search">

    <label for="sort">Сортировать по</label>
    <select id="sort" name="sort">
        <?php foreach ($sortFields as $key => $name): ?>
            <option value="<?= htmlspecialchars($key) ?>" <?= $sort === $key ? 'selected' : '' ?>>
                <?= htmlspecialchars($name) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="order">
        <option value="asc" <?= $order === 'asc' ? 'selected' : '' ?>>по возрастанию</option>
        <option value="desc" <?= $order === 'desc' ? 'selected' : '' ?>>по убыванию</option>
    </select>

    <button type="submit">Применить</button>
</form>

<?php if (count($books) === 0): ?>
    <p>Книг не найдено</p>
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
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($books as $book): ?>
            <tr>
                <td><?= htmlspecialchars((string) $book['id']) ?></td>
                <td><?= htmlspecialchars($book['title']) ?></td>
                <td><?= htmlspecialchars($book['author']) ?></td>
                <td><?= htmlspecialchars($book['genre_name']) ?></td>
                <td><?= htmlspecialchars($book['tags_text']) ?></td>
                <td class="stars"><?= stars((int) $book['rating']) ?></td>
                <td><?= htmlspecialchars($book['read_date']) ?></td>
                <td><?= nl2br(htmlspecialchars($book['review'])) ?></td>
                <td><?= htmlspecialchars($book['created_at']) ?></td>
                <td class="actions">
                    <a href="edit.php?id=<?= (int) $book['id'] ?>&engine=native" class="button">Редактировать</a>

                    <form action="index.php?engine=native" method="POST"
                          onsubmit="return confirm('Удалить книгу?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <button type="submit" class="delete">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2><?= htmlspecialchars($formTitle) ?></h2>
<?php require __DIR__ . '/form.php'; ?>
