@echo off
echo ========================================================
echo   CORRIGINDO INSTALACAO DO CHOCOLATEY E NODE.JS
echo ========================================================
echo.
echo O script detectou que o Chocolatey ja existe, mas parece
echo estar corrompido ou bloqueando a nova instalacao.
echo.
echo Vamos remove-lo manualmente para instalar do zero.
echo.

if exist "C:\ProgramData\chocolatey" (
    echo Removendo C:\ProgramData\chocolatey...
    rmdir /s /q "C:\ProgramData\chocolatey"
) else (
    echo Pasta Chocolatey nao encontrada, prosseguindo...
)

echo.
echo Instalando Chocolatey...
powershell -NoProfile -InputFormat None -ExecutionPolicy Bypass -Command "[System.Net.ServicePointManager]::SecurityProtocol = 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://community.chocolatey.org/install.ps1'))"

echo.
echo Instalando Node.js LTS (v18+)...
call refreshenv
choco install nodejs-lts -y --force

echo.
echo Verificando instalacao...
node -v
npm -v

echo.
echo Agora voltando para a pasta do app mobile...
cd mobile-app
call npm install

pause
