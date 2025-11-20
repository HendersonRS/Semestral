# -*- mode: ruby -*-
# vi: set ft=ruby :

VAGRANTFILE_API_VERSION = "2"

Vagrant.configure(VAGRANTFILE_API_VERSION) do |config|
  config.vm.box_check_update = false

  # ========= WEB (Apache + PHP) =========
  config.vm.define "web" do |web|
    web.vm.box = "ubuntu/jammy64"
    web.vm.hostname = "webserver"
    web.vm.network "private_network", ip: "192.168.56.12"

    # Sincroniza toda la carpeta del proyecto al DocumentRoot
    web.vm.synced_folder ".", "/var/www/html", owner: "www-data", group: "www-data"

    web.vm.provider "virtualbox" do |vb|
      vb.name   = "webserver"
      vb.memory = 1024
      vb.cpus   = 1
    end

    web.vm.provision "shell", inline: <<-SHELL
      export DEBIAN_FRONTEND=noninteractive
      apt-get update
      apt-get install -y apache2 php libapache2-mod-php php-mysqli

      systemctl enable apache2
      systemctl restart apache2
    SHELL
  end

  # ========= MYSQL MASTER =========
  config.vm.define "master" do |master|
    master.vm.box = "ubuntu/jammy64"
    master.vm.hostname = "mysql-master"
    master.vm.network "private_network", ip: "192.168.56.10"

    master.vm.provider "virtualbox" do |vb|
      vb.name   = "mysql-master"
      vb.memory = 1024
      vb.cpus   = 1
    end

    master.vm.synced_folder ".", "/vagrant"

    master.vm.provision "shell", inline: <<-SHELL
      export DEBIAN_FRONTEND=noninteractive

      apt-get update
      apt-get install -y mysql-server

      # Escuchar en todas las interfaces
      sed -i "s/^bind-address.*/bind-address = 0.0.0.0/" /etc/mysql/mysql.conf.d/mysqld.cnf

      # Configuración de maestro
      echo "server-id = 1" >> /etc/mysql/mysql.conf.d/mysqld.cnf
      echo "log_bin = /var/log/mysql/mysql-bin.log" >> /etc/mysql/mysql.conf.d/mysqld.cnf

      systemctl restart mysql

      # Usuario de replicación
      mysql -uroot -e "CREATE USER IF NOT EXISTS 'replica'@'%' IDENTIFIED BY 'replica';"
      mysql -uroot -e "GRANT REPLICATION SLAVE ON *.* TO 'replica'@'%';"
      mysql -uroot -e "FLUSH PRIVILEGES;"

      # Crear base y tablas desde tu script
      mysql -uroot < /vagrant/sql/database.sql

      # Limpiar binlog para que empiece en 000001, pos 4
      mysql -uroot -e "RESET MASTER;"
    SHELL
  end

  # ========= MYSQL SLAVE =========
  config.vm.define "slave" do |slave|
    slave.vm.box = "ubuntu/jammy64"
    slave.vm.hostname = "mysql-slave"
    slave.vm.network "private_network", ip: "192.168.56.11"

    slave.vm.provider "virtualbox" do |vb|
      vb.name   = "mysql-slave"
      vb.memory = 1024
      vb.cpus   = 1
    end

    slave.vm.provision "shell", inline: <<-SHELL
      export DEBIAN_FRONTEND=noninteractive

      apt-get update
      apt-get install -y mysql-server

      sed -i "s/^bind-address.*/bind-address = 0.0.0.0/" /etc/mysql/mysql.conf.d/mysqld.cnf

      echo "server-id = 2" >> /etc/mysql/mysql.conf.d/mysqld.cnf
      echo "relay-log = /var/log/mysql/mysql-relay-bin.log" >> /etc/mysql/mysql.conf.d/mysqld.cnf

      systemctl restart mysql

      # Apuntar el esclavo al maestro
      mysql -uroot -e "
        CHANGE MASTER TO
          MASTER_HOST='192.168.56.10',
          MASTER_USER='replica',
          MASTER_PASSWORD='replica',
          MASTER_LOG_FILE='mysql-bin.000001',
          MASTER_LOG_POS=4;
        START SLAVE;
      "
    SHELL
  end
end
