#!/bin/sh

# Copy php.ini
cp /lampy/web/php/php.ini /usr/local/etc/php/php.ini

# Off access log
sed -i "s|access.log = /proc/self/fd/2|access.log = /dev/null|g" /usr/local/etc/php-fpm.d/docker.conf

# Xdebug config
echo "xdebug.var_display_max_children=128" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
echo "xdebug.var_display_max_data=1024" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
echo "xdebug.var_display_max_depth=10" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
echo "xdebug.client_host=host.docker.internal" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
echo "xdebug.mode=debug" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
echo "xdebug.start_with_request=no" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

# Maildev relay
if [ -n "$START_MAILDEV" ]; then
  echo 'relayhost = [maildev]:1025' >> /etc/postfix/main.cf
fi

# run postfix
postfix start

# port fowarding for mysql
  if [ -n "$PORT_FORWARD_MYSQL" ]; then
  local_port=$(echo $PORT_FORWARD_MYSQL | cut -d':' -f1)
  remote_dest=$(echo $PORT_FORWARD_MYSQL | cut -d':' -f2)
  socat TCP-LISTEN:$local_port,reuseaddr,fork TCP:$remote_dest:$local_port &
fi

# port fowarding for postgres
  if [ -n "$PORT_FORWARD_POSTGRES" ]; then
  local_port=$(echo $PORT_FORWARD_POSTGRES | cut -d':' -f1)
  remote_dest=$(echo $PORT_FORWARD_POSTGRES | cut -d':' -f2)
  socat TCP-LISTEN:$local_port,reuseaddr,fork TCP:$remote_dest:$local_port &
fi

# MySQL socket link
ln -s /var/run/mysqld/mysqld.sock /tmp/mysql.sock

# Xdebug start
if [ -n "$START_XDEBUG" ]; then
  sh /lampy/web/php/xon.sh
else
  sh /lampy/web/php/xoff.sh
fi

# Display errors start
if [ -n "$START_DISPLAY_ERROR" ]; then
  sh /lampy/web/php/eon.sh
else
  sh /lampy/web/php/eoff.sh
fi

# php run on html file
if [ -n "$RUN_ON_HTML" ]; then
  echo 'security.limit_extensions = .php .html' >> /usr/local/etc/php-fpm.d/www.conf
fi

# start php-fpm if not run it. (for php5.5)
if ! pgrep -x "php-fpm" > /dev/null; then php-fpm; fi
