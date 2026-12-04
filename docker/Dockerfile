FROM wordpress:php8.3-apache

WORKDIR /var/www/html

ENV DEBIAN_FRONTEND=noninteractive
ENV LL_ALIAS="alias ll='ls --color=auto --group-directories-first -alphv'"
ENV TZ=UTC

RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

# Install packages under Debian
RUN apt-get update \
    && apt-get install -y \
        apt-transport-https \
        ca-certificates \
        default-mysql-client \
        git \
        unzip \
        vim \
        wget \
        zip \
    && rm -rf /var/lib/apt/lists/*

# ll alias
RUN grep -qF "$LL_ALIAS" ~/.bashrc || echo "$LL_ALIAS" >> ~/.bashrc

# Install composer
RUN php -r "readfile('https://getcomposer.org/installer');" | php -- --install-dir=/usr/bin/ --filename=composer

# Install WP-CLI
RUN curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o /usr/local/bin/wp \
    && chmod +x /usr/local/bin/wp

# Install the latest stable Xdebug via PECL (builds against the image's PHP)
# This keeps Xdebug up-to-date without pinning a specific branch.
RUN pecl install xdebug && rm -rf /tmp/pear

# Enable xdebug
RUN docker-php-ext-enable xdebug

COPY docker-entrypoint-custom.sh wp-setup.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint-custom.sh /usr/local/bin/wp-setup.sh

ENTRYPOINT ["docker-entrypoint-custom.sh"]
CMD ["apache2-foreground"]
