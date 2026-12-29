@echo off
rem Starts the application on this computer only. Close the three windows to stop it.
cd /d "%~dp0..\.."
where php >nul 2>nul || set "PATH=C:\xampp\php;%PATH%"

rem Company logos need the GD extension. This loads it for these windows only and leaves XAMPP unchanged.
php -m | findstr /i /x gd >nul || set "PHP_INI_SCAN_DIR=%~dp0php"

start "LMS emails and jobs" cmd /k php artisan queue:listen --queue=high,default,low --tries=1
start "LMS scheduled tasks" cmd /k php artisan schedule:work
start "LMS website" cmd /k php artisan serve --host=127.0.0.1 --port=8000
timeout /t 4 >nul
start "" http://127.0.0.1:8000
