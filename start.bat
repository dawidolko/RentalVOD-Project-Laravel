%systemDrive%\xampp\mysql\bin\mysql -uroot -e "CREATE DATABASE IF NOT EXISTS rentalVOD;"

if %errorlevel% neq 0 msg %username% "Nie udalo sie utworzyc bazy danych." && exit /b %errorlevel%

php -r "copy('.env.example', '.env');"

call composer install

@REM call composer update

call composer require stripe/stripe-php

call composer require bensampo/laravel-enum

call composer require hoa/ruler

call composer require --dev barryvdh/laravel-ide-helper

call php artisan key:generate

@REM call php artisan migrate

@REM call php artisan db:seed

call php artisan migrate:fresh --seed

call php artisan ide-helper:generate

call php artisan serve

start http://127.0.0.1:8000

code .
