FROM php:8.3-apache
RUN docker-php-ext-install mysqli \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'expose_php=Off\nsession.cookie_secure=1\nsession.use_strict_mode=1\n' > "$PHP_INI_DIR/conf.d/safarly.ini" \
 && sed -i 's/Indexes FollowSymLinks/FollowSymLinks/g' /etc/apache2/apache2.conf
WORKDIR /var/www/html
COPY *.php *.css *.js ./
COPY assets/ assets/
ENV SAFARLY_ENV=production
EXPOSE 80
CMD sed -i "s/^Listen 80$/Listen ${PORT:-80}/" /etc/apache2/ports.conf && sed -i "s/:80>/:${PORT:-80}>/" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground

