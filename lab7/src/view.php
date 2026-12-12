<?php

declare(strict_types=1);

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

/**
 * Возвращает выбранный шаблонизатор из параметра engine в URL
 *
 * @return string native или twig
 */
function getEngine(): string
{
    if (($_GET['engine'] ?? '') === 'twig') {
        return 'twig';
    }

    return 'native';
}

/**
 * Добавляет к адресу параметр engine, чтобы не терять выбранный шаблонизатор
 *
 * @param string $url Адрес
 * @return string Адрес с параметром engine
 */
function url(string $url): string
{
    $separator = str_contains($url, '?') ? '&' : '?';

    return $url . $separator . 'engine=' . getEngine();
}

/**
 * Перенаправляет на другую страницу
 *
 * @param string $url Адрес
 * @return void
 */
function redirect(string $url): void
{
    header('Location: ' . url($url));
    exit;
}

/**
 * Превращает оценку в звёздочки, например 4 => ★★★★☆
 *
 * @param int $rating Оценка от 1 до 5
 * @return string Строка со звёздочками
 */
function stars(int $rating): string
{
    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
}

/**
 * Создаёт объект Twig и регистрирует свой фильтр stars
 *
 * @return Environment Объект Twig
 */
function getTwig(): Environment
{
    $loader = new FilesystemLoader(__DIR__ . '/../templates/twig');
    $twig = new Environment($loader);

    $twig->addFilter(new TwigFilter('stars', 'stars'));

    return $twig;
}

/**
 * Выводит страницу через нативный шаблон или через Twig
 *
 * @param string $template Имя шаблона без расширения
 * @param array $vars Переменные для шаблона
 * @return void
 */
function render(string $template, array $vars): void
{
    $vars['engine'] = getEngine();
    $vars['csrfToken'] = getCsrfToken();

    if ($vars['engine'] === 'twig') {
        echo getTwig()->render($template . '.twig', $vars);
        return;
    }

    extract($vars);

    ob_start();
    require __DIR__ . '/../templates/native/' . $template . '.php';
    $content = ob_get_clean();

    require __DIR__ . '/../templates/native/layout.php';
}
