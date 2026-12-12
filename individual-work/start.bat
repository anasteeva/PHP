@echo off
chcp 65001 >nul
rem запуск встроенного сервера PHP с нужными расширениями
rem папка с расширениями берётся рядом с php.exe

for /f "delims=" %%i in ('php -r "echo dirname(PHP_BINARY);"') do set PHP_DIR=%%i

echo Сайт будет доступен по адресу http://localhost:8000
php -d extension_dir="%PHP_DIR%\ext" -d extension=pdo_sqlite -d extension=mbstring -S localhost:8000 -t public public/index.php
