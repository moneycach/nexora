@echo off
cd /d C:\Users\Administrator\Documents\Nexora
echo Otimizando aplicacao Web (Laravel)...

echo Limpando caches antigos...
call php artisan optimize:clear

echo Gerando cache de configuracao...
call php artisan config:cache

echo Gerando cache de rotas...
call php artisan route:cache

echo Gerando cache de views...
call php artisan view:cache

echo Otimizacao concluida com sucesso!
