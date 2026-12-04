#!/usr/bin/env bash
set -e

cd /var/www/html

# 0) descarta o cache de configuração da subida anterior
# Removido no arquivo, e não via `php artisan config:clear`, porque um desligamento abrupto
# (a portaria não tem nobreak) pode deixar o cache truncado — e um cache corrompido derruba o
# boot de QUALQUER comando artisan, inclusive o próprio config:clear. É regravado no passo 5.
rm -f "${APP_CONFIG_CACHE:-bootstrap/cache/config.php}"
# legado: instalações anteriores gravavam em bootstrap/cache/, dentro do bind mount — o arquivo
# sobrevive no host e quebra `php artisan test` lá. Limpa uma vez e não volta.
rm -f bootstrap/cache/config.php

# 1) .env (copia do exemplo na primeira subida)
if [ ! -f .env ]; then
    echo "[entrypoint] criando .env a partir do .env.example"
    cp .env.example .env
fi

# 2) dependências (só se vendor não estiver presente no volume)
if [ ! -d vendor ]; then
    echo "[entrypoint] instalando dependências do composer"
    composer install --no-interaction --prefer-dist --no-progress
fi

# 3) APP_KEY (gera se ainda não houver)
if ! grep -q '^APP_KEY=base64:' .env; then
    echo "[entrypoint] gerando APP_KEY"
    php artisan key:generate --force
fi

# 4) espera o MySQL ficar pronto e aplica as migrations (com retry)
echo "[entrypoint] aguardando o banco e aplicando migrations"
for i in $(seq 1 30); do
    if php artisan migrate --force; then
        break
    fi
    echo "[entrypoint] migrate falhou (banco indisponível ou app não inicializou)... tentativa $i/30"
    sleep 2
done

# 5) cacheia a configuração
# APP_ENV/APP_DEBUG vêm do compose (variável real vence o .env), então o cache congela a app em
# production/debug desligado. O scheduler não passa por este entrypoint: ele lê este mesmo
# arquivo pelo volume compartilhado. Mudou o .env? Reinicie o container — este passo regrava.
echo "[entrypoint] cacheando a configuração"
php artisan config:cache

# 6) sobe o servidor
echo "[entrypoint] iniciando o servidor em 0.0.0.0:8000"
exec php artisan serve --host=0.0.0.0 --port=8000
