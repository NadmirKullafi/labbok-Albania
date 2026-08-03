@echo off
REM ============================================================================
REM  LABBOK - instalimi i bazes se te dhenave me nje klikim
REM
REM  Importon database\labbok_full_dump.sql me utf8mb4. Ai flamur eshte
REM  I DETYRUESHEM: pa te, klienti i Windows-it e lexon skedarin permes
REM  codepage-it te konsoles dhe shkronjat shqipe prishen (e -> ├½).
REM ============================================================================
setlocal
cd /d "%~dp0"

set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
set "DUMP=database\labbok_full_dump.sql"

echo.
echo   LABBOK - instalimi i bazes se te dhenave
echo   ========================================
echo.

if not exist "%MYSQL%" (
  echo   [X] Nuk u gjet MySQL te: %MYSQL%
  echo       Instalo XAMPP, ose ndrysho rrugen ne krye te ketij skedari.
  goto :fund
)
if not exist "%DUMP%" (
  echo   [X] Nuk u gjet dump-i: %DUMP%
  echo       Nise kete skedar nga brenda dosjes labbok-store.
  goto :fund
)

REM A eshte nisur MySQL?
"%MYSQL%" -u root -e "SELECT 1;" >nul 2>&1
if errorlevel 1 (
  echo   [X] MySQL nuk pergjigjet.
  echo       Hap XAMPP Control Panel dhe kliko Start te MySQL, pastaj provo prap.
  goto :fund
)

echo   [!] KUJDES: kjo fshin bazen ekzistuese "labbok" nese ka.
echo.
set /p OK="   Vazhdojme? (p/j): "
if /i not "%OK%"=="p" if /i not "%OK%"=="y" (
  echo   U anulua.
  goto :fund
)

echo.
echo   Duke importuar...
"%MYSQL%" -u root --default-character-set=utf8mb4 < "%DUMP%"
if errorlevel 1 (
  echo   [X] Importimi deshtoi.
  goto :fund
)

REM Verifikim: numrat duhet te dalin, jo zero.
echo.
echo   Verifikim:
for /f %%a in ('"%MYSQL%" -u root -N -e "SELECT COUNT(*) FROM labbok.labbok_products;" 2^>nul') do echo      produkte : %%a
for /f %%a in ('"%MYSQL%" -u root -N -e "SELECT COUNT(*) FROM labbok.labbok_product_images;" 2^>nul') do echo      foto     : %%a
echo.
echo   [OK] Gati. Nis Apache dhe hap:
echo        http://localhost/labbok-store/
echo.

:fund
echo.
pause
endlocal
