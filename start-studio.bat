@echo off
:: LaunchKit Studio Launcher (Windows)
cd /d "%~dp0"

echo =====================================================
echo  Launching LaunchKit Studio...
echo =====================================================

where python >nul 2>nul
if %ERRORLEVEL% equ 0 (
  python studio.py 3000
  pause
  exit /b
)

where node >nul 2>nul
if %ERRORLEVEL% equ 0 (
  node studio.js 3000
  pause
  exit /b
)

echo Error: Neither Python 3 nor Node.js was found on your system.
echo Please install Python 3 or Node.js to use LaunchKit Studio Live Editor.
pause
