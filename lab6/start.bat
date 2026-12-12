@echo off
chcp 65001 >nul
for /f "delims=" %%i in ('php -r "echo dirname(PHP_BINARY);"') do set PHP_DIR=%%i
echo http://localhost:8000
php -d extension_dir="%PHP_DIR%\ext" -d extension=mbstring -S localhost:8000
