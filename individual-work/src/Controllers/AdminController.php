<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\Book;
use App\Models\Genre;
use App\Models\User;

/**
 * Админ панель, доступна только пользователям с ролью admin
 *
 * Функции администратора:
 * 1 просмотр статистики
 * 2 создание аккаунтов с ролью администратора
 * 3 изменение роли пользователя
 * 4 удаление пользователей
 * 5 управление жанрами: просмотр, добавление, переименование, удаление
 * 6 управление всеми книгами: просмотр, редактирование, удаление
 */
class AdminController extends Controller
{
    /**
     * Проверка роли выполняется для любого метода этого контроллера
     */
    public function __construct()
    {
        Auth::requireAdmin();
    }

    /**
     * Главная страница админки со статистикой
     *
     * @return void
     */
    public function dashboard(): void
    {
        $userModel = new User();

        $this->render('admin/dashboard', [
            'title' => 'Админ панель',
            'stats' => (new Book())->stats(),
            'usersCount' => $userModel->count(),
            'adminsCount' => $userModel->count('admin'),
            'genresCount' => count((new Genre())->all()),
        ]);
    }

    /**
     * Список пользователей
     *
     * @return void
     */
    public function users(): void
    {
        $this->render('admin/users', [
            'title' => 'Пользователи',
            'users' => (new User())->all(),
            'roles' => User::ROLES,
        ]);
    }

    /**
     * Форма создания нового администратора
     *
     * @return void
     */
    public function createAdminForm(): void
    {
        $this->render('admin/create_admin', ['title' => 'Новый администратор', 'errors' => [], 'old' => []]);
    }

    /**
     * Создаёт аккаунт с ролью администратора
     *
     * @return void
     */
    public function createAdmin(): void
    {
        $this->checkCsrf();

        $validator = AuthController::validateAccount($_POST);
        if (!$validator->passes()) {
            $this->render('admin/create_admin', [
                'title' => 'Новый администратор',
                'errors' => $validator->errors(),
                'old' => $_POST,
            ]);
            return;
        }

        (new User())->create($validator->value('username'), $validator->value('email'), $validator->value('password'), 'admin');
        $this->flash('success', 'Администратор ' . $validator->value('username') . ' создан');
        $this->redirect('/admin/users');
    }

    /**
     * Меняет роль пользователя
     *
     * @return void
     */
    public function changeRole(): void
    {
        $this->checkCsrf();

        $userId = (int) ($_POST['id'] ?? 0);
        $role = (string) ($_POST['role'] ?? '');

        if (!array_key_exists($role, User::ROLES) || (new User())->findById($userId) === null) {
            $this->flash('error', 'Неверные данные');
        } elseif ($userId === (int) Auth::user()['id']) {
            // иначе можно случайно остаться без доступа к админке
            $this->flash('error', 'Нельзя изменить свою собственную роль');
        } else {
            (new User())->updateRole($userId, $role);
            $this->flash('success', 'Роль изменена');
        }
        $this->redirect('/admin/users');
    }

    /**
     * Удаляет пользователя вместе с его книгами
     *
     * @return void
     */
    public function deleteUser(): void
    {
        $this->checkCsrf();

        $userId = (int) ($_POST['id'] ?? 0);
        if ($userId === (int) Auth::user()['id']) {
            $this->flash('error', 'Нельзя удалить свой аккаунт');
        } else {
            (new User())->delete($userId);
            $this->flash('success', 'Пользователь удалён');
        }
        $this->redirect('/admin/users');
    }

    /**
     * Список жанров с формой добавления
     *
     * @return void
     */
    public function genres(): void
    {
        $this->render('admin/genres', [
            'title' => 'Жанры',
            'genres' => (new Genre())->allWithBookCount(),
        ]);
    }

    /**
     * Добавляет жанр
     *
     * @return void
     */
    public function genreStore(): void
    {
        $this->checkCsrf();

        $error = $this->validateGenreName(null);
        if ($error !== null) {
            $this->flash('error', $error);
        } else {
            (new Genre())->create(trim($_POST['name']));
            $this->flash('success', 'Жанр добавлен');
        }
        $this->redirect('/admin/genres');
    }

    /**
     * Переименовывает жанр
     *
     * @return void
     */
    public function genreUpdate(): void
    {
        $this->checkCsrf();

        $id = (int) ($_POST['id'] ?? 0);
        $error = $this->validateGenreName($id);
        if ($error !== null) {
            $this->flash('error', $error);
        } else {
            (new Genre())->update($id, trim($_POST['name']));
            $this->flash('success', 'Жанр переименован');
        }
        $this->redirect('/admin/genres');
    }

    /**
     * Удаляет жанр, если к нему не привязаны книги
     *
     * @return void
     */
    public function genreDelete(): void
    {
        $this->checkCsrf();

        if ((new Genre())->delete((int) ($_POST['id'] ?? 0))) {
            $this->flash('success', 'Жанр удалён');
        } else {
            $this->flash('error', 'Нельзя удалить жанр, в котором есть книги');
        }
        $this->redirect('/admin/genres');
    }

    /**
     * Таблица всех книг с кнопками редактирования и удаления
     *
     * @return void
     */
    public function books(): void
    {
        $this->render('admin/books', [
            'title' => 'Все книги',
            'books' => (new Book())->all(),
            'formats' => Book::FORMATS,
        ]);
    }

    /**
     * Проверяет название жанра из формы
     *
     * @param int|null $exceptId id жанра при переименовании
     * @return string|null Текст ошибки или null, если всё в порядке
     */
    private function validateGenreName(?int $exceptId): ?string
    {
        $validator = new Validator($_POST);
        $validator
            ->required('name', 'Название жанра')
            ->length('name', 'Название жанра', 2, 50)
            ->pattern('name', '/^[\p{L}\s\-]+$/u', 'Название жанра может содержать только буквы, пробелы и дефисы');

        if (!$validator->passes()) {
            return array_values($validator->errors())[0];
        }
        if ((new Genre())->nameExists($validator->value('name'), $exceptId)) {
            return 'Такой жанр уже есть';
        }
        return null;
    }
}
