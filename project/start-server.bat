@echo off
setlocal
cd /d "%~dp0"

where php >nul 2>nul
if errorlevel 1 (
    echo.
    echo  [ERROR] PHP was not found in PATH.
    echo  Install PHP 8.1+ or add its folder to PATH, then try again.
    echo.
    pause
    exit /b 1
)

echo.
echo  GHOSTNET x HELIX - local preview server
echo  Open: http://127.0.0.1:8000/index1.php
echo  Open: http://127.0.0.1:8000/index2.php
echo.
echo  Press Ctrl+C to stop the server.
echo.

php -S 127.0.0.1:8000 -t .
