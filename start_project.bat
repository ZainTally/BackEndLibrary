@echo off

cd /d "D:\MY_programs\vs_Code\laravel\BackEnd_Library"

start "Laravel Server" cmd /k php artisan serve

start "Laravel Scheduler" cmd /k php artisan schedule:work

exit