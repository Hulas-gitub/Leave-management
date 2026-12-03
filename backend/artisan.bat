@echo off
if "%1"=="serve" (
    "C:\xampp\php84\php.exe" "%~dp0artisan" serve --port=8001 %2 %3 %4 %5 %6 %7 %8 %9
) else (
    "C:\xampp\php84\php.exe" "%~dp0artisan" %*
)
