<?php
/**
 * Таблица пользователей
 *
 * @var array $users Пользователи
 * @var array $roles Роли
 * @var array $currentUser Текущий администратор
 */
use App\Core\Csrf;
?>
<h1>Пользователи</h1>
<p><a href="/admin" class="muted">&larr; Админ панель</a> &nbsp; <a href="/admin/users/create" class="button">+ Новый администратор</a></p>

<div class="table-wrap">
<table class="table">
    <thead>
    <tr><th>ID</th><th>Логин</th><th>Email</th><th>Книг</th><th>Дата регистрации</th><th>Роль</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($users as $user): ?>
        <?php $isMe = (int) $user['id'] === (int) $currentUser['id']; ?>
        <tr>
            <td><?= (int) $user['id'] ?></td>
            <td><?= e($user['username']) ?><?= $isMe ? ' (вы)' : '' ?></td>
            <td><?= e($user['email']) ?></td>
            <td><?= (int) $user['books_count'] ?></td>
            <td><?= e($user['created_at']) ?></td>
            <td>
                <?php if ($isMe): ?>
                    <?= e($roles[$user['role']]) ?>
                <?php else: ?>
                    <form action="/admin/users/role" method="post" class="inline-form">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                        <select name="role">
                            <?php foreach ($roles as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $user['role'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="button button--small">OK</button>
                    </form>
                <?php endif; ?>
            </td>
            <td>
                <?php if (!$isMe): ?>
                    <form action="/admin/users/delete" method="post" data-confirm="Удалить пользователя и все его книги?">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                        <button type="submit" class="button button--small button--danger">Удалить</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
