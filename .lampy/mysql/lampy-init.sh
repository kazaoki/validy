#!/bin/bash

# MariDB の場合でも mysqld コマンドが利用できるように
if command -v mariadbd > /dev/null 2>&1; then
  ln -s /usr/sbin/mariadbd /usr/sbin/mysqld
fi

# 既にDBが存在している場合の起動完了ログ出力を追加
sed -i "/DATABASE_ALREADY_EXISTS='true'/a mysql_note 'Database already exists.'" $(command -v docker-entrypoint.sh)

# TimeZone set
# ------------
cp -p /usr/share/zoneinfo/Asia/Tokyo /etc/localtime
echo 'Asia/Tokyo' > /etc/timezone

# Set config group
echo '[mysqld]' >> /etc/mysql/my.cnf

# Set query log
# -------------------------
if [ $QUERY_LOG = '1' ]; then
  mkdir -p /var/log/mysql/
  echo 'general_log = ON' >> /etc/mysql/my.cnf
  echo 'general_log_file = /var/log/mysql/query.log' >> /etc/mysql/my.cnf
  touch /var/log/mysql/query.log
  chmod 0666 /var/log/mysql/query.log
  sed -i "/init process done. Ready for start up./a echo '=== SQL QUERY LOG START ===' && tail -f /var/log/mysql/query.log &" $(command -v docker-entrypoint.sh)
fi

# Set query cache
# -------------------------
if [ $QUERY_CACHE = '1' ]; then
  echo 'query_cache_limit=2M' >> /etc/mysql/my.cnf
  echo 'query_cache_size=64M' >> /etc/mysql/my.cnf
  echo 'query_cache_type=1' >> /etc/mysql/my.cnf
  echo 'event-scheduler=1' >> /etc/mysql/my.cnf
  echo "CREATE EVENT flush_query_cache ON SCHEDULE EVERY 1 DAY STARTS '2019-05-24 05:00:00' ENABLE DO FLUSH QUERY CACHE;" > /docker-entrypoint-initdb.d/flush-query-cache.sql
fi

# Set other settings
# -------------------
echo 'max_connections=1000' >> /etc/mysql/my.cnf

# MySQLのバージョンを取得
# -------------------------
mysql_version=$(mysql --version | grep -oP '[0-9]+\.[0-9]+\.[0-9]+' | head -1)
major_version=$(echo "$mysql_version" | cut -d. -f1)
minor_version=$(echo "$mysql_version" | cut -d. -f2)

# 複数DBセットアップ
# -------------------------
if [ -n "$MYSQL_ACCOUNT_JSON" ]; then
  accounts=$(echo "$MYSQL_ACCOUNT_JSON" | sed 's/&quot;/"/g' | sed 's/\[//;s/\]//;s/},{/}\n{/g')
  for account in $accounts; do
    name=$(echo "$account" | sed -n 's/.*"name":"\([^"]*\)".*/\1/p')
    user=$(echo "$account" | sed -n 's/.*"user":"\([^"]*\)".*/\1/p')
    pass=$(echo "$account" | sed -n 's/.*"pass":"\([^"]*\)".*/\1/p' | sed 's/&amp;/\&/g' | sed 's/&lt;/\</g' | sed 's/&gt;/\>/g' | sed 's/&quot;/\"/g')
    dump=$(echo "$account" | sed -n 's/.*"dump":"\([^"]*\)".*/\1/p')
    INIT_SQL="/docker-entrypoint-initdb.d/init-$name.sql"
    echo "DROP DATABASE IF EXISTS \`$name\`;" >> $INIT_SQL
    echo "CREATE DATABASE IF NOT EXISTS \`$name\`;" >> $INIT_SQL
    # MySQLのバージョンによって分岐
    if [ "$major_version" -gt 5 ] || ([ "$major_version" -eq 5 ] && [ "$minor_version" -ge 7 ]); then
      # MySQL 5.7以上の場合
      echo "CREATE USER IF NOT EXISTS '$user'@'%' IDENTIFIED BY '$pass';" >> $INIT_SQL
      echo "GRANT ALL PRIVILEGES ON \`$name\`.* TO '$user'@'%' WITH GRANT OPTION;" >> $INIT_SQL
    else
      # MySQL 5.6以下の場合
      echo "GRANT ALL PRIVILEGES ON \`$name\`.* TO '$user'@'%' IDENTIFIED BY '$pass';" >> $INIT_SQL
    fi
    dump_path="/dumps/$dump"
    if [ -f "$dump_path" ] && [[ "$dump" == *.sql.gz ]]; then
      dump="${dump%.gz}"
      gunzip -c "$dump_path" > "/tmp/$dump"
    elif [ -f "$dump_path" ] && [[ "$dump" == *.sql ]]; then
      cp "$dump_path" "/tmp/$dump"
    fi
    if [ -f "/tmp/$dump" ]; then
      echo "USE \`$name\`; SOURCE /tmp/$dump;" >> $INIT_SQL
    fi
  done
fi

# ポート番号変更
# -------------------------
# echo 'port=3307' >> /etc/mysql/my.cnf
