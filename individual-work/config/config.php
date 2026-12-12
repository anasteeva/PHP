<?php

declare(strict_types=1);

// основные настройки приложения
return [
    'app_name' => 'Книжная полка',
    'app_url' => 'http://localhost:8000',
    'db_path' => __DIR__ . '/../storage/database.sqlite',
    // вместо настоящей отправки письма сохраняются в этот файл
    'mail_log' => __DIR__ . '/../storage/mails.log',
    // сколько минут действует ссылка для сброса пароля
    'reset_token_lifetime' => 60,
];
