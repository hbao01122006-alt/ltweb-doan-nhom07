@echo off
setlocal
cd /d "%~dp0"
for %%D in (C D E) do (
  if exist "%%D:\laragon\bin\php" for /d %%P in ("%%D:\laragon\bin\php\php-8.1.10*") do if exist "%%~fP\php.exe" set "PATH=%%~fP;%PATH%"
)
where php >nul 2>&1 || goto failed
if not exist ".env.testing" copy /y ".env.testing.example" ".env.testing" >nul
php artisan config:clear || goto failed
php artisan homestay:test-prepare --env=testing || goto failed
php artisan migrate --env=testing --force || goto failed
if not exist "test-results" mkdir "test-results"
php artisan homestay:test-concurrency --env=testing > "test-results\dat-trung.txt" 2>&1
set "RC=%ERRORLEVEL%"
type "test-results\dat-trung.txt"
echo Log: %CD%\test-results\dat-trung.txt
if not "%RC%"=="0" goto failed
exit /b 0
:failed
echo Kiem tra PHP pdo_mysql, MySQL va .env.testing (ltw06_test only).
exit /b 1
