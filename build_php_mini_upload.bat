@echo off
setlocal
powershell -ExecutionPolicy Bypass -File "%~dp0build_php_mini_upload.ps1"
if errorlevel 1 exit /b %errorlevel%
echo.
echo php_mini_upload hazir.
endlocal
