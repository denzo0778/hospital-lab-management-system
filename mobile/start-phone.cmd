@echo off
cd /d "%~dp0"
set "NODE_HOME=C:\Program Files\nodejs"
set "PATH=%NODE_HOME%;%PATH%"
if not exist "node_modules" (
  echo Installing mobile dependencies...
  call npm install
  if errorlevel 1 (
    echo Dependency installation failed.
    pause
    exit /b 1
  )
)
echo Connect your phone to the same Wi-Fi, then scan the QR code with Expo Go.
call npx expo start --go --lan
pause
