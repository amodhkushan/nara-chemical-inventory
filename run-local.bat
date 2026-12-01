@echo off
setlocal
REM Chemical Inventory - run on localhost (Windows + XAMPP).  Double-click, or run from the project folder.
REM 1) Start MySQL in the XAMPP Control Panel
REM 2) First time only: import database\local_setup_with_demo.sql in phpMyAdmin

REM always work from the folder this file is in (also when started as administrator or from a shortcut)
cd /d "%~dp0"

set INVENTORY_DEV_LOGIN=1
set "PORT=8090"
set "PHP_EXE=C:\xampp\php\php.exe"
if not exist "%PHP_EXE%" set "PHP_EXE=php"

"%PHP_EXE%" -v >nul 2>&1
if errorlevel 1 (
  echo.
  echo  [ERROR] PHP was not found.
  echo          Install XAMPP in C:\xampp, or edit the PHP_EXE line in this file
  echo          to point to your php.exe.
  goto :end
)

if not exist "tests\router.php" (
  echo.
  echo  [ERROR] tests\router.php not found. Keep run-local.bat in the project folder.
  echo          Current folder: %CD%
  goto :end
)

"%PHP_EXE%" -m | findstr /i /c:"mysqli" >nul
if errorlevel 1 (
  echo.
  echo  [WARNING] The mysqli extension is not enabled in this PHP, so pages cannot reach the database.
  echo            In php.ini remove the semicolon before  extension=mysqli
)

netstat -ano | findstr /r /c:":%PORT% .*LISTENING" >nul
if not errorlevel 1 (
  echo.
  echo  [ERROR] Port %PORT% is already in use by another program.
  echo          Close it, or change the PORT line at the top of this file.
  goto :end
)

echo.
echo  Open:  http://localhost:%PORT%/
echo  Stop with Ctrl+C
echo.
"%PHP_EXE%" -S localhost:%PORT% tests/router.php
echo.
echo  The server stopped. Exit code: %errorlevel%

:end
echo.
pause
endlocal
