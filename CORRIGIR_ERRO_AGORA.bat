@echo off
setlocal enabledelayedexpansion

TITLE Corrigindo Erro Node.js Assertion Failed

echo ========================================================
echo   FERRAMENTA DE CORRECAO DE AMBIENTE NODE.JS
echo ========================================================
echo.
echo O erro "Assertion failed: new_time >= loop->time" ocorre
echo devido a um bug na biblioteca libuv do Node.js em
echo versoes antigas ou quando o relogio do Windows esta
echo dessincronizado.
echo.

echo 1. Tentando sincronizar o relogio do Windows...
sc start w32time >nul 2>&1
w32tm /resync /nowait >nul 2>&1
echo    (Se falhar, voce precisara ajustar a hora manualmente)
echo.

echo 2. Limpando cache e arquivos de projeto...
cd mobile-app
if exist node_modules (
    echo    - Removendo node_modules...
    rmdir /s /q node_modules
)
if exist package-lock.json (
    echo    - Removendo package-lock.json...
    del package-lock.json
)

echo 3. Limpando cache do NPM...
call npm cache clean --force

echo.
echo ========================================================
echo   PASSO CRITICO: ATUALIZACAO DO NODE.JS
echo ========================================================
echo.
echo Para resolver este erro definitivamente, voce DEVE
echo instalar a versao LTS mais recente do Node.js.
echo.
echo A versao atual parece estar corrompida ou antiga.
echo.
echo Por favor, faca o seguinte AGORA:
echo.
echo 1. Baixe o Node.js v20 LTS aqui: https://nodejs.org/dist/v20.11.0/node-v20.11.0-x64.msi
echo 2. Instale o arquivo baixado.
echo 3. Reinicie este terminal.
echo 4. Rode "npm install" novamente.
echo.
echo Pressione qualquer tecla para tentar rodar o install
echo mesmo assim (pode falhar novamente se nao atualizar)...
pause

echo.
echo Tentando instalar dependencias...
call npm install --no-audit

if %errorlevel% neq 0 (
    echo.
    echo [FALHA] O erro persiste.
    echo SOLUCAO: Desinstale o Node.js atual e instale a versao 20 LTS.
) else (
    echo.
    echo [SUCESSO] Instalacao concluida!
    echo Iniciando o app...
    call npm start
)

pause
