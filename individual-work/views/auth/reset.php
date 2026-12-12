<?php
/**
 * Форма нового пароля
 *
 * @var string $token Токен из ссылки
 * @var array $errors Ошибки проверки
 */
use App\Core\Csrf;
?>
<h1>Новый пароль</h1>

<form action="/reset-password" method="post" class="form form--narrow" novalidate data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">

    <div class="field">
        <label for="password">Новый пароль *</label>
        <input type="password" id="password" name="password" required minlength="8" maxlength="72"
               pattern="(?=.*[A-Za-z])(?=.*\d).+" data-pattern-message="Нужна хотя бы одна буква и одна цифра">
        <span class="field__error"><?= e($errors['password'] ?? '') ?></span>
    </div>

    <div class="field">
        <label for="password_confirm">Повторите пароль *</label>
        <input type="password" id="password_confirm" name="password_confirm" required data-same-as="password">
        <span class="field__error"><?= e($errors['password_confirm'] ?? '') ?></span>
    </div>

    <button type="submit" class="button">Сохранить пароль</button>
</form>
