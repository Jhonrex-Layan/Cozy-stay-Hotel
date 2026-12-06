FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod remoteip headers \
 && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/hardening.conf \
 && a2enconf hardening \
 && sed -i "/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/" /etc/apache2/apache2.conf
COPY . /var/www/html/
RUN mv /var/www/html/docker/install.php /opt/install.php \
 && mv /var/www/html/docker/start.sh /opt/start.sh \
 && rm -rf /var/www/html/docker /var/www/html/Dockerfile /var/www/html/.dockerignore \
 && chmod +x /opt/start.sh \
 && chown -R www-data:www-data /var/www/html
HEALTHCHECK --interval=30s --timeout=5s CMD curl -fs http://localhost:${PORT:-8080}/login.php >/dev/null || exit 1
CMD ["/opt/start.sh"]
