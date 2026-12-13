@echo off
setlocal
cd /d "%~dp0"
where node >nul 2>&1 || (echo Install Node.js 22 first. & exit /b 1)
where npm >nul 2>&1 || (echo npm missing. & exit /b 1)
if not exist ".audit-tools\node_modules\lighthouse\cli\index.js" (
  call npm install --prefix .audit-tools --no-save --package-lock=false lighthouse@12
  if errorlevel 1 exit /b 1
)
node scripts/audit-web.mjs %*
exit /b %errorlevel%
