@echo off
setlocal
set "EVO_DIR=%~dp0evolution-api"
if not exist "%EVO_DIR%\package.json" (
  echo Evolution API not found in "%EVO_DIR%".
  exit /b 1
)
echo Starting Evolution API from "%EVO_DIR%"...
start "Evolution API" cmd /k "cd /d "%EVO_DIR%" && npm run dev:server"
echo Done.
