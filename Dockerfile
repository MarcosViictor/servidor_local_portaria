FROM php:8.3-cli
RUN apt-get update && apt-get install -y libzip-dev unzip && docker-php-ext-install pdo_mysql zip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
# Cache de configuração FORA do bind mount: gravado em bootstrap/cache/ ele apareceria na
# árvore de trabalho do dev e quebraria `php artisan test` no host (config cacheada ignora
# os <env force> do phpunit.xml). Ver APP_CONFIG_CACHE no docker-compose.yml.
RUN mkdir -p /var/cache/laravel
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh
CMD ["entrypoint.sh"]
