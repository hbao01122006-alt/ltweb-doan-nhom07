@echo off
setlocal
cd /d "%~dp0"
rem Prefer the installed PHP 8.1.10 in this process only.
for %%D in (C D E) do (
  if exist "%%D:\laragon\bin\php" for /d %%P in ("%%D:\laragon\bin\php\php-8.1.10*") do if exist "%%~fP\php.exe" set "PATH=%%~fP;%PATH%"
)
where php >nul 2>&1
if errorlevel 1 goto php_missing

php -r "exit(version_compare(PHP_VERSION,'8.1.10','<') ? 1 : 0);"
if errorlevel 1 goto php_old
php -r "exit(extension_loaded('pdo_mysql') ? 0 : 1);"
if errorlevel 1 goto php_mysql
if not exist "vendor\autoload.php" goto vendor_missing
if not exist ".env" copy /y ".env.example" ".env" >nul
if not exist ".env" goto failed

php artisan config:clear
if errorlevel 1 goto failed
php artisan view:clear
if errorlevel 1 goto failed
php artisan homestay:demo-local
if errorlevel 1 goto failed

if not exist "public\storage" mklink /J "public\storage" "%CD%\storage\app\public"

rem Cua so thu hai chay bo lap lich: tu huy don cho coc qua 30 phut (dong cua so nay de dung).
start "LTW06 scheduler" /min cmd /c "php artisan schedule:work"

php artisan serve --host=127.0.0.1 --port=8000
if errorlevel 1 goto failed
exit /b 0

:php_missing
echo Mo Laragon ^> Terminal va chay lai CHAY_LARAGON.cmd.
goto failed

:php_old
echo Du an can PHP 8.1.10 tro len. Kiem tra bang php -v.
goto failed

:php_mysql
echo Hay bat extension pdo_mysql trong PHP cua Laragon.
goto failed

:vendor_missing
echo Hay giai nen toan bo ZIP de co thu muc vendor.
goto failed

:failed
echo Kiem tra thong bao tren. Bat MySQL trong Laragon truoc khi chay lai.
pause
exit /b 1
