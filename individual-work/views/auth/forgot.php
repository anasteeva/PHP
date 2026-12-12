<?php
/**
 * Форма восстановления пароля
 *
 * @var string|null $error Ошибка
 */
use App\Core\Csrf;
?>
<h1>Восстановление пароля</h1>

<form action="/forgot-password" method="post" class="form form--narrow" novalidate data-validate>
    <?= Csrf::field() ?>
    <p>Введите email, указанный при регистрации, и мы отправим ссылку для смены пароля</p>

    <div class="field">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" required>
        <span class="field__error"><?= e($error ?? '') ?></span>
    </div>

    <button type="submit" class="button">Отправить ссылку</button>
</form>
