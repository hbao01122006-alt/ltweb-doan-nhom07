@echo off
setlocal
cd /d "%~dp0"
where php >nul 2>&1 || goto failed
if not exist ".env.testing" copy /y ".env.testing.example" ".env.testing" >nul
php artisan config:clear || goto failed
php artisan key:generate --env=testing --force || goto failed
php artisan homestay:test-prepare --env=testing || goto failed
if exist "vendor\bin\phpunit.bat" goto run
where composer >nul 2>&1 || goto composer_missing
composer install --prefer-dist --no-interaction || goto failed
:run
php artisan test
if errorlevel 1 goto failed
exit /b 0
:composer_missing
echo Mo Laragon Terminal. Can Composer de cai require-dev tu composer.lock.
:failed
echo Kiem tra PHP, MySQL va .env.testing. Chi dung database ltw06_test.
pause
exit /b 1
