<?php
/**
 * Общий макет всех страниц: шапка с меню, сообщения и подвал
 *
 * @var string $title Заголовок страницы
 * @var string $content Готовый HTML страницы
 * @var array|null $currentUser Вошедший пользователь
 * @var array|null $flash Сообщение после действия
 */
use App\Core\Csrf;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? '') ?> | Книжная полка</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="header">
    <div class="container header__inner">
        <a href="/" class="logo">Книжная полка</a>
        <nav class="nav">
            <a href="/">Главная</a>
            <a href="/books">Каталог</a>
            <?php if ($currentUser): ?>
                <a href="/books/my">Мои книги</a>
                <a href="/books/create">Добавить книгу</a>
                <?php if ($currentUser['role'] === 'admin'): ?>
                    <a href="/admin" class="nav__admin">Админ панель</a>
                <?php endif; ?>
                <form action="/logout" method="post" class="nav__logout">
                    <?= Csrf::field() ?>
                    <button type="submit" class="link-button">Выйти (<?= e($currentUser['username']) ?>)</button>
                </form>
            <?php else: ?>
                <a href="/login">Вход</a>
                <a href="/register">Регистрация</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container main">
    <?php if ($flash): ?>
        <div class="alert alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="footer">
    <div class="container">Индивидуальная работа по веб программированию, 2026</div>
</footer>

<script src="/js/validation.js"></script>
</body>
</html>
