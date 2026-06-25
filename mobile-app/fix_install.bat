@echo off
echo ==========================================
echo   Corrigindo Instalação do Nexora Mobile
echo ==========================================
echo.

echo 1. Verificando versao do Node...
node -v
echo.

echo 2. Limpando cache do NPM (isso pode corrigir o erro de Assertion)...
call npm cache clean --force
echo.

echo 3. Removendo instalacoes anteriores corrompidas...
if exist node_modules (
    echo    - Removendo pasta node_modules...
    rmdir /s /q node_modules
)
if exist package-lock.json (
    echo    - Removendo package-lock.json...
    del package-lock.json
)
echo.

echo 4. Instalando dependencias do projeto...
echo    Isso pode levar alguns minutos. Aguarde...
call npm install
if %errorlevel% neq 0 (
    echo.
    echo [ERRO] A instalacao falhou.
    echo Solucao recomendada:
    echo 1. Baixe e instale a versao LTS mais recente do Node.js em https://nodejs.org/
    echo 2. Reinicie o computador.
    echo 3. Tente rodar este script novamente.
    pause
    exit /b %errorlevel%
)

echo.
echo 5. Instalacao concluida com sucesso!
echo.
echo Iniciando o aplicativo...
call npm start

pause
