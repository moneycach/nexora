@echo off
echo ==========================================
echo   Correcao de Erro do Node.js (Clock Sync)
echo ==========================================
echo.
echo Tentando corrigir o erro "Assertion failed: new_time >= loop->time"...
echo.

echo 1. Parando servico de tempo...
net stop w32time

echo 2. Configurando servidor NTP (pool.ntp.org)...
w32tm /config /syncfromflags:manual /manualpeerlist:"0.pool.ntp.org 1.pool.ntp.org"

echo 3. Iniciando servico de tempo...
net start w32time

echo 4. Forcando sincronizacao...
w32tm /config /update
w32tm /resync

echo.
echo Se a sincronizacao falhou acima, tente ajustar a hora do Windows manualmente nas Configuracoes.
echo.

echo 5. Tentando rodar npm install novamente...
cd mobile-app
call npm install

pause
