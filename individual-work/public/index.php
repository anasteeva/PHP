<?php

declare(strict_types=1);

// встроенный сервер PHP сам отдаёт существующие файлы, например css и js
if (PHP_SAPI === 'cli-server') {
    $requestedFile = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($requestedFile)) {
        return false;
    }
}

require __DIR__ . '/../src/bootstrap.php';

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\BookController;
use App\Controllers\HomeController;
use App\Core\Router;

$router = new Router();

// общедоступные страницы
$router->get('/', [HomeController::class, 'index']);
$router->get('/books', [BookController::class, 'index']);
$router->get('/book', [BookController::class, 'show']);

// регистрация, вход и восстановление пароля
$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'forgotForm']);
$router->post('/forgot-password', [AuthController::class, 'forgot']);
$router->get('/reset-password', [AuthController::class, 'resetForm']);
$router->post('/reset-password', [AuthController::class, 'reset']);

// только для вошедших пользователей
$router->get('/books/my', [BookController::class, 'my']);
$router->get('/books/create', [BookController::class, 'create']);
$router->post('/books/create', [BookController::class, 'store']);
$router->get('/books/edit', [BookController::class, 'edit']);
$router->post('/books/edit', [BookController::class, 'update']);
$router->post('/books/delete', [BookController::class, 'delete']);

// только для администратора
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->get('/admin/users', [AdminController::class, 'users']);
$router->get('/admin/users/create', [AdminController::class, 'createAdminForm']);
$router->post('/admin/users/create', [AdminController::class, 'createAdmin']);
$router->post('/admin/users/role', [AdminController::class, 'changeRole']);
$router->post('/admin/users/delete', [AdminController::class, 'deleteUser']);
$router->get('/admin/genres', [AdminController::class, 'genres']);
$router->post('/admin/genres/create', [AdminController::class, 'genreStore']);
$router->post('/admin/genres/update', [AdminController::class, 'genreUpdate']);
$router->post('/admin/genres/delete', [AdminController::class, 'genreDelete']);
$router->get('/admin/books', [AdminController::class, 'books']);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
