<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Базовый контроллер с общими методами для всех контроллеров
 */
class Controller
{
    /**
     * Выводит шаблон страницы внутри общего макета
     *
     * @param string $view Путь к шаблону внутри папки views без .php
     * @param array $data Переменные, которые будут доступны в шаблоне
     * @return void
     */
    public function render(string $view, array $data = []): void
    {
        extract($data);
        $currentUser = Auth::user();
        $flash = $this->takeFlash();

        // сначала собираем саму страницу, потом вставляем её в макет
        ob_start();
        require __DIR__ . '/../../views/' . $view . '.php';
        $content = ob_get_clean();

        require __DIR__ . '/../../views/layout.php';
    }

    /**
     * Перенаправляет пользователя на другую страницу
     *
     * @param string $path Адрес, куда нужно перейти
     * @return never
     */
    protected function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }

    /**
     * Сохраняет короткое сообщение, которое покажется на следующей странице
     *
     * @param string $type Тип сообщения: success или error
     * @param string $message Текст сообщения
     * @return void
     */
    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /**
     * Достаёт сообщение из сессии и сразу удаляет его
     *
     * @return array|null Сообщение или null, если его нет
     */
    private function takeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    /**
     * Проверяет CSRF токен у POST запроса и останавливает работу, если он неверный
     *
     * @return void
     */
    protected function checkCsrf(): void
    {
        if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            exit('Сессия устарела, обновите страницу и попробуйте ещё раз');
        }
    }

    /**
     * Показывает страницу ошибки и останавливает работу
     *
     * @param int $code HTTP код ошибки
     * @param string $message Текст для пользователя
     * @return never
     */
    protected function abort(int $code, string $message): never
    {
        http_response_code($code);
        $this->render('errors/error', ['title' => 'Ошибка ' . $code, 'code' => $code, 'message' => $message]);
        exit;
    }
}
