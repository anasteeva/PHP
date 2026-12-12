<?php
/**
 * Страница ошибки
 *
 * @var int $code Код ошибки
 * @var string $message Текст ошибки
 */
?>
<h1>Ошибка <?= (int) $code ?></h1>
<p><?= e($message) ?></p>
<p><a href="/">Вернуться на главную</a></p>
