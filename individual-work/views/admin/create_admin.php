<?php
/**
 * Форма создания администратора
 *
 * @var array $errors Ошибки проверки
 * @var array $old Введённые данные
 */
use App\Core\Csrf;
?>
<h1>Новый администратор</h1>
<p><a href="/admin/users" class="muted">&larr; К списку пользователей</a></p>

<form action="/admin/users/create" method="post" class="form form--narrow" novalidate data-validate>
    <?= Csrf::field() ?>

    <div class="field">
        <label for="username">Логин *</label>
        <input type="text" id="username" name="username" required minlength="3" maxlength="30"
               pattern="[a-zA-Z0-9_]+" data-pattern-message="Только латинские буквы, цифры и _"
               value="<?= e(old($old, 'username')) ?>">
        <span class="field__error"><?= e($errors['username'] ?? '') ?></span>
    </div>

    <div class="field">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" required maxlength="100" value="<?= e(old($old, 'email')) ?>">
        <span class="field__error"><?= e($errors['email'] ?? '') ?></span>
    </div>

    <div class="field">
        <label for="password">Пароль *</label>
        <input type="password" id="password" name="password" required minlength="8" maxlength="72"
               pattern="(?=.*[A-Za-z])(?=.*\d).+" data-pattern-message="Нужна хотя бы одна буква и одна цифра">
        <span class="field__error"><?= e($errors['password'] ?? '') ?></span>
    </div>

    <div class="field">
        <label for="password_confirm">Повторите пароль *</label>
        <input type="password" id="password_confirm" name="password_confirm" required data-same-as="password">
        <span class="field__error"><?= e($errors['password_confirm'] ?? '') ?></span>
    </div>

    <button type="submit" class="button">Создать администратора</button>
</form>
