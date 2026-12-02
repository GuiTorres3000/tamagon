@echo off
REM Clique duplo aqui: prepara o banco, sobe o site, abre o navegador e o VS Code.
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0iniciar.ps1"
echo.
pause
