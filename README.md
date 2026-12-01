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
php bin/console doctrine:fixtures:load   # données de démo
php -S 127.0.0.1:8000 -t public
```

## Modèle de données
| Entité | Rôle |
|---|---|
| `User` | clients et administrateurs (ROLE_USER / ROLE_ADMIN) |
| `Categorie` | catégories du menu (Entrées, Plats, Desserts, Boissons) |
| `Plat` | plats du menu, avec image uploadée |
| `Reservation` | réservations de table d'un client |
| `Commande` / `LigneCommande` | commandes d'un client et leurs lignes |

Comptes de démo : `admin@resto.tn` / `admin123`, `client@resto.tn` / `client123`
