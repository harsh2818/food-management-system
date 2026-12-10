@echo off
REM Windows setup: copies project into XAMPP htdocs and imports the database.
REM Prerequisite: XAMPP installed in C:\xampp with Apache and MySQL STARTED in the control panel.
set XAMPP=C:\xampp
set DEST=%XAMPP%\htdocs\food-management-system
if not exist "%XAMPP%\mysql\bin\mysql.exe" (
  echo XAMPP not found at %XAMPP%. Install XAMPP first, or edit XAMPP= in this file.
  pause & exit /b 1
)
xcopy /E /I /Y "%~dp0." "%DEST%" >nul
"%XAMPP%\mysql\bin\mysql.exe" -u root -e "source %DEST:\=/%/database.sql"
if errorlevel 1 (
  echo Database import failed. Is MySQL started in the XAMPP control panel?
  pause & exit /b 1
)
echo.
echo Done! Open http://localhost/food-management-system/
echo Admin: admin@food.com / Admin@123
pause
