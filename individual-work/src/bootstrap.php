<?php

declare(strict_types=1);

/**
 * Общая подготовка приложения перед обработкой запроса
 */

// классы из пространства имён App ищутся в папке src
spl_autoload_register(function (string $className): void {
    $prefix = 'App\\';
    if (!str_starts_with($className, $prefix)) {
        return;
    }
    $relativePath = str_replace('\\', '/', substr($className, strlen($prefix)));
    $file = __DIR__ . '/' . $relativePath . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/helpers.php';

$config = require __DIR__ . '/../config/config.php';
if (!is_file($config['db_path'])) {
    require __DIR__ . '/../database/init.php';
}

App\Core\Auth::startSession();
