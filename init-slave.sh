#!/bin/bash
set -e

# Configure replication handshake dynamically
mariadb -u root -p"$MYSQL_ROOT_PASSWORD" <<-EOSQL
CHANGE MASTER TO
  MASTER_HOST='db-master',
  MASTER_USER='$REPLICATION_USER',
  MASTER_PASSWORD='$REPLICATION_PASSWORD',
  MASTER_LOG_FILE='mysql-bin.000001',
  MASTER_LOG_POS=0;
START SLAVE;
EOSQL
