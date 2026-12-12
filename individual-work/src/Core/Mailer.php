<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Отправка писем
 * Для учебного проекта письма не уходят на почту, а записываются в файл storage/mails.log,
 * чтобы не нужно было настраивать почтовый сервер
 */
class Mailer
{
    /**
     * Сохраняет письмо в лог файл
     *
     * @param string $to Email получателя
     * @param string $subject Тема письма
     * @param string $body Текст письма
     * @return void
     */
    public static function send(string $to, string $subject, string $body): void
    {
        $config = require __DIR__ . '/../../config/config.php';
        $letter = "==============================\n"
            . 'Дата: ' . date('Y-m-d H:i:s') . "\n"
            . "Кому: {$to}\n"
            . "Тема: {$subject}\n\n"
            . $body . "\n\n";
        file_put_contents($config['mail_log'], $letter, FILE_APPEND);
    }
}
