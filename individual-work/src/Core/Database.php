<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Подключение к базе данных SQLite через PDO
 */
class Database
{
    private static ?PDO $connection = null;

    /**
     * Возвращает подключение к базе, создаёт его только один раз за запрос
     *
     * @return PDO Объект подключения
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $config = require __DIR__ . '/../../config/config.php';
            // PDO::connect возвращает объект Pdo\Sqlite, у которого есть метод createFunction
            $pdo = PDO::connect('sqlite:' . $config['db_path']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            // в SQLite проверка внешних ключей по умолчанию выключена
            $pdo->exec('PRAGMA foreign_keys = ON');
            // встроенный LOWER в SQLite понимает только латиницу,
            // поэтому для поиска по русским словам добавляем свою функцию
            $pdo->createFunction('lower_utf8', fn (?string $text): string => mb_strtolower((string) $text), 1);
            self::$connection = $pdo;
        }

        return self::$connection;
    }
}
