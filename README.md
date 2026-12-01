# PRJ-sym — Le Resto

Application Symfony de restaurant : les clients consultent le menu, commandent des plats et réservent des tables ; les administrateurs gèrent le site depuis un dashboard.

## Stack
- PHP 8.2, Symfony 7.4
- MySQL / MariaDB (Doctrine ORM)
- Twig + Bootstrap 5

## Installation
```bash
git clone https://github.com/ghaithmh1/PRJ-sym.git
cd PRJ-sym
composer install
# adapter DATABASE_URL dans .env.local si besoin
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php -S 127.0.0.1:8000 -t public
```
