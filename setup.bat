@echo off
REM Wholesale Club: double-click to connect the database and update it (creates DB, migrate, first-time data, clear cache).
REM ডাবল-ক্লিক করুন: ডাটাবেজ না থাকলে বানাবে, migrate করবে, ক্যাশ পরিষ্কার করবে। আপনার .env আর পুরনো ডাটা ঠিক থাকবে।
cd /d "%~dp0"
set PHPEXE=php
if exist "C:\xampp\php\php.exe" set PHPEXE=C:\xampp\php\php.exe
"%PHPEXE%" artisan wc:install %*
echo.
pause
