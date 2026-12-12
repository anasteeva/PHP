@echo off
chcp 65001 >nul
for /f "delims=" %%i in ('php -r "echo dirname(PHP_BINARY);"') do set PHP_DIR=%%i
set EXT=-d extension_dir="%PHP_DIR%\ext" -d extension=pdo_sqlite -d extension=mbstring
php %EXT% migrate.php
echo http://localhost:8000
php %EXT% -S localhost:8000
