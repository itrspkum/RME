@echo off
set PATH=C:\xampp\php83;%PATH%
cd /d "%~dp0"
echo Menjalankan SIMRS EMR pada http://127.0.0.1:8000 menggunakan PHP 8.3...
php -v
php artisan serve --host=127.0.0.1 --port=8000
