<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Простой маршрутизатор: связывает адрес страницы с методом контроллера
 */
class Router
{
    private array $routes = [];

    /**
     * Добавляет маршрут для GET запроса
     *
     * @param string $path Адрес страницы, например /books
     * @param array $handler Класс контроллера и имя метода
     * @return void
     */
    public function get(string $path, array $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    /**
     * Добавляет маршрут для POST запроса
     *
     * @param string $path Адрес страницы
     * @param array $handler Класс контроллера и имя метода
     * @return void
     */
    public function post(string $path, array $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    /**
     * Находит подходящий маршрут и вызывает нужный метод контроллера
     *
     * @param string $method HTTP метод запроса
     * @param string $uri Полный адрес запроса
     * @return void
     */
    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $handler = $this->routes[$method][$path] ?? null;
        if ($handler === null) {
            http_response_code(404);
            (new Controller())->render('errors/404', ['title' => 'Страница не найдена']);
            return;
        }

        [$controllerClass, $action] = $handler;
        (new $controllerClass())->$action();
    }
}
