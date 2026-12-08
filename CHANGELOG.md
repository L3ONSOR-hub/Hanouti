# Hanouti v12 : fluidité et transitions
- **Transitions entre les pages** : l'en-tête reste en place et le contenu glisse en fondu (View Transitions natives de Chrome, Edge et Safari récents ; court fondu de sortie ailleurs). La photo du produit cliqué « glisse » jusqu'à la fiche produit, et revient à sa carte au retour.
- **Navigation plus rapide** : sur Chrome / Edge, la fiche produit est préparée au survol d'un lien (règles de spéculation), elle s'affiche presque instantanément.
- **Barre de chargement** fine en haut de l'écran pendant une navigation, un envoi de formulaire ou une requête AJAX (masquée pour les réponses instantanées et pour le compteur de notifications).
- **Panier** : montants (sous-totaux, TVA, total) qui défilent jusqu'à la nouvelle valeur, ligne supprimée qui se replie sans saut, pastille du panier dont le chiffre glisse, quantité qui réagit au clic, catalogue dont la hauteur ne saute plus pendant un filtrage.
- **Micro-interactions** : boutons qui s'enfoncent au clic, flèches qui avancent au survol, particules autour du cœur des favoris, favoris qui arrivent en cascade, menus et fenêtres qui s'ouvrent en douceur, images qui apparaissent en fondu une fois chargées, bouton « retour en haut » en fondu.
- **Notifications éclair** : entrée souple, barre de compte à rebours, pause au survol.
- **Formulaires** : focus doré, libellé du champ actif coloré, champ invalide signalé (bordure rouge + léger tremblement), barre de robustesse du mot de passe animée.
- **Paiement** : la carte de démonstration se retourne pour afficher le CVV, et prend la couleur VISA / Mastercard selon le numéro.
- **Suivi de commande et étapes du paiement** : l'avancement se dessine étape par étape, l'étape en cours pulse doucement.
- Correctif : l'aperçu rapide ne se fermait pas après « Ajouter au panier » (le champ `name="id"` masquait l'identifiant du formulaire).
- Accessibilité : tout est désactivé ou réduit avec « Réduire les animations » (prefers-reduced-motion). Aucune nouvelle bibliothèque ; PHP et Bootstrap inchangés (seul `payment.php` reçoit le verso de la carte).

---

# Hanouti v11 : documentation de l'architecture
- Ajout de `docs/Architecture_Hanouti_expliquee.pdf` / `.docx` : chaque dossier et chaque fichier expliqués (rôle, langage, justification), code important ligne par ligne, questions probables du professeur, cohérence avec le cahier des charges v6.
- Aucun changement du code du site (identique à la v10).

---

# Hanouti v10 : accueil épuré
- Accueil : suppression des compteurs « produits / catégories / avis clients » sous la recherche (et de leur animation).
- Cahier des charges v6 : capture de l'accueil mise à jour.

---

# Hanouti v9 : vraies photos des produits
- Les 24 produits de démonstration ont maintenant de vraies photos (Wikimedia Commons, licences libres CC0 / CC BY / CC BY-SA),
  recadrées en 4:3 (800 × 600) et stockées dans `assets/products/pNN.jpg` (aucun lien externe).
- `seed.sql` et `install_data.php` pointent vers les `.jpg`. Une base déjà installée est mise à jour automatiquement
  à la première visite (ou avec `sql/update_v9_photos.sql`).
- Nouvelle page `credits.php` (lien « Crédits photos » en bas de page) et fichier `docs/CREDITS_PHOTOS.md` : source, auteur et licence de chaque photo.
- Affichage adapté aux photos : vignettes, aperçu rapide, favoris et cartes de l'accueil.

---

# Hanouti v8 : installation plus robuste
- `install.php` ne dépend plus seulement de `database.sql` / `seed.sql` : il cherche aussi dans `sql/`, puis utilise la copie intégrée
  `install_data.php` (régénérée par `php tools/build_install_data.php`). Fins de ligne Windows (CRLF) acceptées.
- Si aucun script n'est trouvé, message clair en français et l'installation s'arrête (plus d'erreur « Table categories doesn't exist »).

---

# Hanouti v7 : conforme au cahier des charges v4

## Correctifs
- Panier : les boutons + / − écrasaient le jeton de sécurité, la mise à jour de quantité était refusée (« Session expirée »). Corrigé.
- Textes encore en anglais traduits (slogan « Votre boutique, votre trésor », logo, facture, titres de page).
- `seed.sql` crée un compte administrateur et un compte client de démonstration (import manuel sans `install.php`).

## Conformité au cahier des charges
- E-mails envoyés avec **PHPMailer** (SMTP Mailtrap configurable dans `install.php` / `config.local.php`), via un **observateur** (`on()` / `emit()`).
- Factures PDF générées avec **Dompdf** à la création de la commande, enregistrées dans `factures/` (`invoices.chemin_pdf`), HT / TVA / TTC.
- Diagramme de cas d'utilisation ajouté, diagramme de classes refait (attributs privés, méthodes publiques), séquences régénérées.
- `Dockerfile` + `docker-compose.yml` (PHP-Apache, MySQL, phpMyAdmin) et intégration continue GitHub Actions (syntaxe PHP, base, déploiement FTP).

## Interface
- 24 illustrations produits uniques (fond zellige), tableau de bord aux couleurs Hanouti.
- Animations : barre de progression, titre doré animé, cartes produits en 3D, image qui s'envole vers le panier, bandeau défilant,
  apparition en cascade du catalogue, onde sur les boutons, loupe sur la fiche produit, parallaxe de l'accueil.

---

# Hanouti v6 : nouveau nom, nouveau thème, nouvelle interface

## Identité
- Le site s'appelle désormais **Hanouti** (حانوتي, « mon magasin » en darija). Slogan : *Votre boutique, votre trésor*
- Thème **Zellige Emerald** : émeraude profond, or doux, ivoire ; Playfair Display (titres) + DM Sans (texte) + Reem Kufi (arabe)
- Nouveau logo (étoile à 8 branches et porte de boutique), favicon, en-tête, pied de page, facture PDF et e-mails aux couleurs Hanouti
- Base de données par défaut : `hanouti` (pour une base existante nommée `kenz`, garder le nom dans `config.local.php`)

## Interface
- Accueil refondu : bandeau d'accueil avec produits à la une (les plus commentés), compteurs animés, tuiles de catégories avec icônes
- Favoris (cœur sur chaque produit, tiroir « Mes favoris », mémorisés dans le navigateur)
- Aperçu rapide d'un produit en fenêtre modale, avec ajout au panier sans quitter la liste
- Pastilles de filtres actifs (supprimables d'un clic), effet de chargement pendant la recherche en direct
- En-tête qui se compacte au défilement, apparition douce des cartes, respect de « réduire les animations »

---

# Hanouti v5 (rappel)

## Dynamique (sans rechargement de page)
- Recherche en direct, tri, filtre prix / en stock / catégorie, pagination sur l'accueil
- Ajout au panier AJAX (compteur animé, notifications éclair), quantités +/- avec totaux en direct, retrait animé
- Cloche de notifications mise à jour toutes les 30 s, lecture des notifications en AJAX
- Fenêtres de confirmation (au lieu de `confirm()`), indicateur de robustesse du mot de passe, afficher/masquer
- Tableau de bord admin : ventes sur 14 jours, statuts, meilleures ventes (Chart.js)

## Nouvelles fonctions
- Annulation de commande par le client (tant que non expédiée) : stock remis, paiement remboursé
- Suivi visuel de livraison en 4 étapes, avis avec étoiles + répartition des notes, produits similaires
- Admin : produits en fenêtre modale avec aperçu, archivage/réactivation, filtres et pagination partout,
  désactivation de comptes, file d'e-mails visible, recherche de commandes
- Facture avec HT / TVA 20 % / TTC ; données de démonstration à l'installation

## Bugs et sécurité corrigés
- Liens d'e-mails figés sur `localhost` (adresse désormais déduite ou configurable) ; `install.php` verrouillé après usage
- Résultat de paiement rejouable ; paiement refusé si les prix/stock changent pendant le paiement
- Changement d'e-mail / mot de passe sans mot de passe actuel ; blocage après 5 échecs de connexion
- Alerte de stock manquante à la rupture ; recherche LIKE avec `%` et `_` ; mots de passe non vérifiés à temps constant
- Retour vers la page voulue après connexion (`next`) ; pages 403/404/500 propres ; erreurs inattendues journalisées
- Images produits locales (plus de dépendance à loremflickr), contraintes SQL (stock >= 0, note 1 à 5), index
