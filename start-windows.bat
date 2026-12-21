@echo off
REM =============================================
REM  ERRONKA - Windows 11 abiarazlea (Laravel 12)
REM =============================================
setlocal

echo.
echo ==========================================
echo   ERRONKA - Bermeoko Udala (Laravel PWA)
echo ==========================================
echo.

REM --- 1. Docker Desktop egiaztatu ---
echo [1/2] Docker Desktop egiaztatzen...
docker info >nul 2>&1
if errorlevel 1 (
    echo.
    echo  [ERROR] Docker Desktop ez dago martxan.
    echo  Ireki Docker Desktop, itxaron prest egon arte, eta saiatu berriro.
    echo.
    pause
    exit /b 1
)

REM --- 2. Konposatu ---
echo [2/2] Edukiontziak eraikitzen eta abiarazten...
docker compose up --build -d

if errorlevel 1 (
    echo.
    echo  [ERROR] Errorea konposatzean.
    pause
    exit /b 1
)

echo.
echo ==========================================
echo   PRESTATUTA!
echo.
echo   Back-office (PWA): http://localhost:8080
echo   Web portala:       http://localhost:8000
echo   Adminer (BD):      http://localhost:8081
echo                      Server:  db
echo                      User:    admin
echo                      Pass:    admin123
echo                      DB:      erronka_galduak
echo.
echo   Geldiarazteko:     stop-windows.bat
echo ==========================================
echo.
pause
