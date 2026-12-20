@echo off
:: Starts the Memphis e-shop locally and opens it in Chrome.
:: Works from wherever this file sits: it uses its own folder as the project folder.
cd /d "%~dp0" || (echo Project folder not found & pause & exit /b 1)

docker info >nul 2>&1 && goto dockerready
echo Starting Docker Desktop...
start "" "C:\Program Files\Docker\Docker\Docker Desktop.exe"
echo Waiting for Docker (this can take a minute)...
:waitdocker
timeout /t 3 >nul
docker info >nul 2>&1 || goto waitdocker
:dockerready

echo Starting WordPress...
call npm run env:start || (echo. & echo wp-env failed to start - send Claude the lines above. & pause & exit /b 1)

start "" chrome --new-window http://localhost:8888
echo.
echo The shop is running at http://localhost:8888  (admin: http://localhost:8888/wp-admin, admin / password)
echo To stop it later: npm run env:stop
pause
