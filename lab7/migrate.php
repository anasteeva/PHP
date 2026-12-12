<?php

declare(strict_types=1);

require_once __DIR__ . '/src/Database.php';

/*
 * Простые миграции
 * Запуск: php migrate.php
 * Применяет все файлы из папки migrations, которых ещё нет в таблице migrations
 */

// SQLite сам создаёт файл базы, но не папку
if (!is_dir(__DIR__ . '/database')) {
    mkdir(__DIR__ . '/database');
}

$pdo = Database::getConnection();

$pdo->exec('CREATE TABLE IF NOT EXISTS migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    applied_at TEXT NOT NULL
)');

$applied = $pdo->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);

$files = glob(__DIR__ . '/migrations/*.sql');
sort($files);

$count = 0;

foreach ($files as $file) {
    $name = basename($file);

    if (in_array($name, $applied, true)) {
        continue;
    }

    $pdo->beginTransaction();

    try {
        $pdo->exec(file_get_contents($file));

        $stmt = $pdo->prepare('INSERT INTO migrations (name, applied_at) VALUES (:name, :applied_at)');
        $stmt->execute(['name' => $name, 'applied_at' => date('Y-m-d H:i:s')]);

        $pdo->commit();
        echo "Применена миграция $name" . PHP_EOL;
        $count++;
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo "Ошибка в миграции $name: " . $e->getMessage() . PHP_EOL;
        exit(1);
    }
}

if ($count === 0) {
    echo 'Новых миграций нет' . PHP_EOL;
}
