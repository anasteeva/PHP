<?php
/**
 * Форма входа
 *
 * @var string|null $error Ошибка входа
 * @var array $old Введённый логин
 */
use App\Core\Csrf;
?>
<h1>Вход</h1>

<form action="/login" method="post" class="form form--narrow" novalidate data-validate>
    <?= Csrf::field() ?>

    <?php if ($error): ?>
        <div class="alert alert--error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="field">
        <label for="login">Логин или email *</label>
        <input type="text" id="login" name="login" required value="<?= e(old($old, 'login')) ?>">
        <span class="field__error"></span>
    </div>

    <div class="field">
        <label for="password">Пароль *</label>
        <input type="password" id="password" name="password" required>
        <span class="field__error"></span>
    </div>

    <button type="submit" class="button">Войти</button>
    <p><a href="/forgot-password">Забыли пароль?</a></p>
    <p>Нет аккаунта? <a href="/register">Зарегистрироваться</a></p>
</form>
