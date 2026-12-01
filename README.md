# PRJ-sym — Le Resto

Application Symfony de restaurant réalisée pour le module **Développement des applications sécurisées**.
Les clients consultent le menu, commandent des plats et réservent des tables ; les administrateurs gèrent le site depuis un back-office.

## Stack
- PHP 8.2, Symfony 7.4 (LTS)
- MySQL / MariaDB (Doctrine ORM + migrations)
- Twig + Bootstrap 5, Chart.js pour les statistiques

## Installation (développement)
```bash
git clone https://github.com/ghaithmh1/PRJ-sym.git
cd PRJ-sym
composer install
# adapter DATABASE_URL dans .env.local si besoin (par défaut : root sans mot de passe, base resto_db)
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load   # données de démo
php -S 127.0.0.1:8000 -t public
```

Comptes de démo : `admin@resto.tn` / `admin123` — `client@resto.tn` / `client123`

## Fonctionnalités

### Côté client
- Inscription, connexion (« se souvenir de moi »), modification du profil et du mot de passe
- Menu avec recherche par mot-clé et filtre par catégorie
- Panier (ajout, modification des quantités, suppression), commande à emporter ou en livraison
- Réservation de table (date future, horaires d'ouverture, 1 à 20 personnes)
- « Mes commandes » et « Mes réservations », avec annulation

### Côté administrateur (`/admin`)
- Tableau de bord : chiffre d'affaires, compteurs, graphiques (7 derniers jours, statuts, top plats)
- CRUD des plats avec **upload d'image**, CRUD des catégories
- Gestion des réservations (CRUD + changement de statut) et des commandes (détail, statut, suppression)
- Gestion des clients (recherche, fiche, modification, droits admin, suppression)

## Modèle de données
| Entité | Rôle |
|---|---|
| `User` | clients et administrateurs (ROLE_USER / ROLE_ADMIN) |
| `Categorie` | catégories du menu (Entrées, Plats, Desserts, Boissons) |
| `Plat` | plats du menu, avec image uploadée |
| `Reservation` | réservations de table d'un client |
| `Commande` / `LigneCommande` | commandes d'un client et leurs lignes |

## Sécurité
| Menace | Protection mise en place | Où |
|---|---|---|
| **Injection SQL** | Requêtes Doctrine avec paramètres liés (`setParameter`), jamais de concaténation | `src/Repository/*` |
| **XSS** | Échappement automatique Twig ; Content-Security-Policy avec *nonce* (un script injecté ne s'exécute pas) ; données passées au JS via `json_encode` | `templates/`, `SecurityHeadersSubscriber` |
| **CSRF** | Token sur tous les formulaires, la connexion, la déconnexion, les suppressions et changements de statut ; cookie de session `SameSite=Lax` | formulaires, `isCsrfTokenValid()` |
| Mots de passe | Hashés (bcrypt/argon via `auto`), 8 caractères min. avec lettre + chiffre | `security.yaml`, `RegistrationFormType` |
| Force brute | 5 tentatives de connexion par minute maximum | `login_throttling` |
| Contrôle d'accès | `/admin` réservé à `ROLE_ADMIN`, `/mon-compte` à `ROLE_USER` | `access_control`, `#[IsGranted]` |
| IDOR (accès aux données d'un autre) | Voter : un client ne voit / annule que SES commandes et réservations | `src/Security/Voter/OwnerVoter.php` |
| Élévation de privilèges | Le rôle n'est jamais lu depuis le formulaire d'inscription | `RegistrationController` |
| Falsification de prix | Le panier ne stocke que des ids/quantités ; les prix sont relus en base à la commande | `CartService`, `CartController` |
| Upload malveillant | Vérification du type réel (MIME), 2 Mo max, nom de fichier régénéré, exécution PHP interdite dans `uploads/` | `PlatType`, `FileUploader`, `public/uploads/.htaccess` |
| Redirection ouverte | Le retour après ajout au panier n'accepte que des chemins internes | `CartController::add` |
| Clickjacking, sniffing | `X-Frame-Options: DENY`, `frame-ancestors 'none'`, `X-Content-Type-Options: nosniff` | `SecurityHeadersSubscriber` |
| CDN compromis | Subresource Integrity (`integrity="sha384-…"`) sur Bootstrap et Chart.js | `base.html.twig` |
| Fuite d'informations | Pages d'erreur personnalisées en production, sans trace technique | `templates/bundles/TwigBundle/Exception/` |

## Mise en production
1. Sur le serveur, définir les variables d'environnement (ou un fichier `.env.prod.local`, **jamais commité**) :
   ```
   APP_ENV=prod
   APP_SECRET=<chaîne aléatoire : php -r "echo bin2hex(random_bytes(32));">
   DATABASE_URL=mysql://user:motdepasse@hote:3306/resto_db?serverVersion=10.4.32-MariaDB&charset=utf8mb4
   ```
2. Déployer :
   ```bash
   composer install --no-dev --optimize-autoloader
   composer dump-env prod
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console asset-map:compile
   php bin/console cache:clear
   ```
3. Faire pointer la racine web sur le dossier `public/` (le fichier `public/.htaccess` gère la réécriture d'URL sous Apache) et activer HTTPS.
4. Créer le premier administrateur (les fixtures ne sont pas installées en production) : s'inscrire sur le site puis
   ```bash
   php bin/console app:make-admin votre@email.tn
   ```

Hébergeurs gratuits compatibles PHP 8.2 + MySQL : AlwaysData, InfinityFree (Apache), ou Railway / Render (Docker).
