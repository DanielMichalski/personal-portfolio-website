FROM php:8.4-apache

RUN apt-get update &&\
    apt-get install --no-install-recommends --assume-yes --quiet msmtp &&\
    rm -rf /var/lib/apt/lists/*
RUN a2enmod rewrite headers expires deflate

# All local mail goes to Mailpit
RUN echo 'sendmail_path = "/usr/bin/msmtp --host=mailpit --port=1025 --from=noreply@localhost -t"' > /usr/local/etc/php/conf.d/mail.ini
