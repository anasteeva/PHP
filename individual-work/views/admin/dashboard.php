<?php
/**
 * Главная страница админ панели
 *
 * @var array $stats Статистика по книгам
 * @var int $usersCount Всего пользователей
 * @var int $adminsCount Из них администраторов
 * @var int $genresCount Количество жанров
 */
?>
<h1>Админ панель</h1>

<section class="stats">
    <div class="stats__item"><b><?= $usersCount ?></b>пользователей</div>
    <div class="stats__item"><b><?= $adminsCount ?></b>администраторов</div>
    <div class="stats__item"><b><?= (int) $stats['total'] ?></b>книг</div>
    <div class="stats__item"><b><?= $genresCount ?></b>жанров</div>
</section>

<div class="grid">
    <a href="/admin/users" class="card card--link">
        <h3>Пользователи</h3>
        <p>Просмотр, смена роли и удаление аккаунтов</p>
    </a>
    <a href="/admin/users/create" class="card card--link">
        <h3>Новый администратор</h3>
        <p>Создание аккаунта с ролью администратора</p>
    </a>
    <a href="/admin/genres" class="card card--link">
        <h3>Жанры</h3>
        <p>Добавление, переименование и удаление жанров</p>
    </a>
    <a href="/admin/books" class="card card--link">
        <h3>Все книги</h3>
        <p>Редактирование и удаление любых книг</p>
    </a>
</div>
