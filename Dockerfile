# 1. ZÁKLADNÍ OBRAZ: Použijeme oficiální PHP 8.3 s předinstalovaným Apache serverem
FROM php:8.3-apache
    
# 2. INSTALACE ZÁVISLOSTÍ: Nainstalujeme systémové knihovny a PHP rozšíření
RUN apt-get update && apt-get install -y \
    libzip-dev \
    unzip \
    git \
    libicu-dev \
    && docker-php-ext-configure intl \
    && docker-php-ext-install pdo_mysql zip intl

# 3. APACHE MODULY: Zapneme mod_rewrite (absolutní nutnost pro Nette router a hezké URL)
RUN a2enmod rewrite

# 4. COMPOSER: Zkopírujeme Composer rovnou z jeho oficiálního Docker obrazu
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 5. PRACOVNÍ SLOŽKA: Přesuneme se do složky, kde bude aplikace žít
WORKDIR /var/www/html

# 6. ZÁVISLOSTI PROJEKTU: Zkopírujeme POUZE composer soubory a nainstalujeme závislosti
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --optimize-autoloader

# 7. ZDROJOVÉ KÓDY: Nyní zkopírujeme zbytek našeho projektu (kromě toho, co je v .dockerignore)
COPY . .

# 8. PRÁVA SLOŽEK: Nette potřebuje zapisovat do temp/ a log/. Dáme práva uživateli 'www-data' (to je Apache)
RUN mkdir -p temp log \
    && chown -R www-data:www-data temp log \
    && chmod -R 777 temp log

# 9. DOCUMENT ROOT: Nette nezačíná v rootu, ale ve složce 'www'. Překonfigurujeme Apache.
ENV APACHE_DOCUMENT_ROOT /var/www/html/www
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

EXPOSE 80