FROM php:8.2-apache
RUN docker-php-ext-install pdo pdo_mysql \
    && pecl install redis \
    && docker-php-ext-enable redis
# Install msmtp to route mail to the 'mailserver' container
RUN apt-get update && apt-get install -y msmtp
RUN echo "sendmail_path = \"/usr/bin/msmtp -t --host=mailserver --port=1025 --from=noreply@nsaproject.local\"" > /usr/local/etc/php/conf.d/mail.ini
COPY . /var/www/html/
