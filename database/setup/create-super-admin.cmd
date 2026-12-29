@echo off
rem Creates the first super admin. Asks for the password in this window and does not store it anywhere else.
cd /d "%~dp0..\.."
where php >nul 2>nul || set "PATH=C:\xampp\php;%PATH%"

php artisan platform:create-super-admin --ansi
echo.
pause
