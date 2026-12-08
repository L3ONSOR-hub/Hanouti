# Hanouti : boutique e-commerce (PHP 8 / MySQL / Bootstrap 5)
*Votre boutique, votre trésor.* · حانوتي


## Installation (XAMPP)
1. Copier le dossier dans `C:\xampp\htdocs\` (ex. `ecommerce`), démarrer Apache et MySQL.
2. Ouvrir http://localhost/ecommerce/ : la page d'installation s'affiche.
3. Saisir les accès MySQL, le compte administrateur et, si vous voulez un tableau de bord rempli,
   cocher « données de démonstration » (clients `client1@demo.ma` … `client8@demo.ma`, mot de passe `Demo1234!`).
4. L'installation se verrouille seule (`install.lock`). Supprimez aussi `install.php`.

**Import manuel (phpMyAdmin)** : importer `database.sql` puis `seed.sql`. Comptes créés par `seed.sql` (à changer en production) :
`admin@hanouti.ma` / `Admin1234!` et `client@hanouti.ma` / `Client1234!`.

**Base existante (version précédente)** : rien à réimporter. La colonne `invoices.chemin_pdf` est ajoutée automatiquement
au premier téléchargement de facture. Pour avoir aussi le compte admin de démonstration, exécutez seulement les dernières lignes de `seed.sql`
(bloc « Comptes de démonstration »).

**Docker** : `docker compose up -d`, puis http://localhost:8080 (phpMyAdmin : http://localhost:8081).

Accès MySQL et réglages : `config.local.php` (ignoré par Git). Clé `app_url` : adresse publique du site,
**à renseigner en production** (liens des e-mails, ex. `https://hanouti.exemple.com`).

## Mise à jour depuis une version précédente
Si votre base s'appelle encore `kenz`, indiquez `'name' => 'kenz'` dans `config.local.php` (ou renommez-la `hanouti`).
Copier les fichiers par-dessus l'ancien site, **sans** écraser `config.local.php` ni `uploads/`.
La table `login_attempts` se crée automatiquement. Les anciennes images externes des produits restent valables ;
les nouvelles installations utilisent des photos locales (`assets/products/pNN.jpg`, crédits dans `docs/CREDITS_PHOTOS.md`
et sur la page `credits.php`). Une base installée avant la v9 passe automatiquement aux photos à la première visite.

## E-mails (PHPMailer + Mailtrap)
Les e-mails sont mis en file (table `jobs`) par un observateur, puis envoyés avec PHPMailer : `php worker.php` (à planifier chaque minute)
ou bouton « Envoyer la file » dans Administration > E-mails (qui affiche aussi les messages, dont le lien de réinitialisation, en local).
Pour les tests, créez une boîte gratuite sur mailtrap.io et ajoutez dans `config.local.php` :
`'mail' => ['host' => 'sandbox.smtp.mailtrap.io', 'port' => 2525, 'user' => '…', 'pass' => '…']`
(ou saisissez-les dans `install.php`). Sans configuration, PHPMailer utilise `mail()` de PHP.

## Factures PDF (Dompdf)
La facture est générée avec Dompdf juste après la commande et enregistrée dans `factures/` (chemin dans `invoices.chemin_pdf`).
Elle est régénérée automatiquement après un changement de statut. Les bibliothèques sont dans `vendor/` (Composer : `composer install`).

## Fichiers
- `config.php`, `functions.php` : connexion, session, CSRF, en-têtes de sécurité, aides (pagination, JSON, anti-force-brute)
- `orders_lib.php` : commande, annulation, livraison (transactions, verrous `FOR UPDATE`)
- `index.php` + `_catalog.php` : catalogue avec recherche, tri, filtres et pagination dynamiques (AJAX)
- `cart.php`, `checkout.php`, `payment.php` : panier AJAX, commande, paiement simulé
- `orders.php`, `notifications.php`, `profile.php`, `invoice.php` (+ `invoice_lib.php`, Dompdf) : espace client, facture PDF HT/TVA/TTC
- `admin.php` : tableau de bord graphique (Chart.js), produits, catégories, commandes, avis, utilisateurs, e-mails
- `assets/app.js`, `assets/style.css` ; `tools/make_product_images.py` régénère les anciennes illustrations SVG (remplacées par de vraies photos depuis la v9)
- `worker.php` : envoi des e-mails en attente ; `vendor/` : PHPMailer et Dompdf
- `Dockerfile`, `docker-compose.yml` : environnement Docker ; `.github/workflows/ci.yml` : vérification et déploiement FTP (secrets `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_DIR`)
- `docs/` : diagrammes UML (cas d'utilisation, classes, séquences) et cahier des charges v4 (PDF et Word)

## Identité visuelle
Voir `docs/BRAND.md` (couleurs, polices, logo). Les couleurs sont des variables CSS en tête de `assets/style.css`.
Fonctions front-end : favoris, aperçu rapide, pastilles de filtres, compteurs animés (v6) ; barre de progression, cartes 3D, envol vers le panier, bandeau défilant, loupe produit (v7, section « Hanouti v7 » de `assets/app.js`).
