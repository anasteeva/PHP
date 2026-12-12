<?php

declare(strict_types=1);

/**
 * Класс для подключения к базе данных через PDO
 */
class Database
{
    /**
     * Единственное подключение к базе
     *
     * @var PDO|null
     */
    private static ?PDO $connection = null;

    /**
     * Возвращает подключение к базе данных
     * Если подключения ещё нет, создаёт его по параметрам из config.php
     *
     * @return PDO Объект подключения
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $config = require __DIR__ . '/../config.php';

            self::$connection = new PDO($config['dsn'], $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            // в SQLite внешние ключи по умолчанию выключены
            self::$connection->exec('PRAGMA foreign_keys = ON');
        }

        return self::$connection;
    }
}
