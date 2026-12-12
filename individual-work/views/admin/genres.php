<?php
/**
 * Управление жанрами
 *
 * @var array $genres Жанры с количеством книг
 */
use App\Core\Csrf;
?>
<h1>Жанры</h1>
<p><a href="/admin" class="muted">&larr; Админ панель</a></p>

<form action="/admin/genres/create" method="post" class="inline-form" novalidate data-validate>
    <?= Csrf::field() ?>
    <div class="field">
        <input type="text" name="name" required minlength="2" maxlength="50" placeholder="Новый жанр">
        <span class="field__error"></span>
    </div>
    <button type="submit" class="button">Добавить</button>
</form>

<div class="table-wrap">
<table class="table">
    <thead><tr><th>ID</th><th>Название</th><th>Книг</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($genres as $genre): ?>
        <tr>
            <td><?= (int) $genre['id'] ?></td>
            <td>
                <form action="/admin/genres/update" method="post" class="inline-form">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= (int) $genre['id'] ?>">
                    <input type="text" name="name" required minlength="2" maxlength="50" value="<?= e($genre['name']) ?>">
                    <button type="submit" class="button button--small">Сохранить</button>
                </form>
            </td>
            <td><?= (int) $genre['books_count'] ?></td>
            <td>
                <form action="/admin/genres/delete" method="post" data-confirm="Удалить жанр?">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= (int) $genre['id'] ?>">
                    <button type="submit" class="button button--small button--danger">Удалить</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
