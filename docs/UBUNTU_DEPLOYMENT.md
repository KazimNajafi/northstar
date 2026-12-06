# Ubuntu Linux Deployment Guide — Northstar Guest House

This guide covers deploying **Northstar Guest House Management System** on **Ubuntu 22.04 / 24.04 LTS** using **Apache2**, **PHP 8+**, and **MariaDB/MySQL**.

## 1. Install Apache2, PHP 8+, and MariaDB

```bash
sudo apt update
sudo apt install -y apache2 mariadb-server php libapache2-mod-php \
  php-mysql php-mbstring php-fileinfo php-gd unzip
```

Enable required Apache modules:

```bash
sudo a2enmod headers rewrite
sudo systemctl enable --now apache2 mariadb
```

## 2. Secure MariaDB & Create Database

```bash
sudo mysql_secure_installation
```

Create the database and least-privilege application user:

```bash
sudo mysql <<'SQL'
CREATE DATABASE IF NOT EXISTS web_project_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'northstar_app'@'localhost'
  IDENTIFIED BY 'REPLACE_WITH_STRONG_PASSWORD';

GRANT SELECT, INSERT, UPDATE, DELETE
  ON web_project_db.*
  TO 'northstar_app'@'localhost';

FLUSH PRIVILEGES;
SQL
```

## 3. Deploy Project Files to `/var/www/northstar`

```bash
sudo mkdir -p /var/www/northstar
sudo unzip northstar-final-submission.zip -d /var/www/northstar
```

Import the schema and seed data:

```bash
sudo mysql web_project_db < /var/www/northstar/schema.sql
sudo mysql web_project_db < /var/www/northstar/seed.sql
```

## 4. Configure `.env` and Permissions

```bash
sudo cp /var/www/northstar/.env.example /var/www/northstar/.env
sudo nano /var/www/northstar/.env
```

Set `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_NAME=web_project_db`, `DB_USER=northstar_app`, and `DB_PASSWORD=REPLACE_WITH_STRONG_PASSWORD`.

Set secure ownership and permissions:

```bash
sudo chown -R www-data:www-data /var/www/northstar
sudo find /var/www/northstar -type d -exec chmod 750 {} \;
sudo find /var/www/northstar -type f -exec chmod 640 {} \;
sudo chmod 750 /var/www/northstar/uploads /var/www/northstar/uploads/receipts
```

## 5. Create Administrator Account

No default administrator password is shipped. Create an admin account via CLI:

```bash
sudo -u www-data php /var/www/northstar/scripts/create-admin.php \
  --name="Northstar Admin" \
  --email="admin@northstarguesthouse.pk" \
  --password="ChooseAStrongAdminPassword123!"
```

## 6. Configure Apache Virtual Host

```bash
sudo cp /var/www/northstar/apache/northstar.conf /etc/apache2/sites-available/northstar.conf
sudo a2dissite 000-default.conf
sudo a2ensite northstar.conf
sudo apache2ctl configtest
sudo systemctl reload apache2
```

Open `http://localhost/` in your browser.
