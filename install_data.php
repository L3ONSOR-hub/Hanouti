<?php
// Fichier généré par tools/build_install_data.php : copie de database.sql et seed.sql pour install.php. Ne pas modifier à la main.
return array (
  'database.sql' => 'CREATE DATABASE IF NOT EXISTS hanouti CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hanouti;

CREATE TABLE IF NOT EXISTS users(
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(60) NOT NULL,
  prenom VARCHAR(60) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  telephone VARCHAR(20),
  adresse VARCHAR(255),
  password VARCHAR(255) NOT NULL,
  role ENUM(\'client\',\'admin\') NOT NULL DEFAULT \'client\',
  actif TINYINT NOT NULL DEFAULT 1,
  reset_token CHAR(64),
  reset_expiration DATETIME
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories(
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products(
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(120) NOT NULL,
  description TEXT,
  prix DECIMAL(10,2) NOT NULL,
  image VARCHAR(255),
  category_id INT,
  stock INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
  seuil_alerte INT NOT NULL DEFAULT 5,
  actif TINYINT NOT NULL DEFAULT 1,
  CHECK (prix > 0),
  FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS carts(
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_items(
  id INT AUTO_INCREMENT PRIMARY KEY,
  cart_id INT NOT NULL,
  product_id INT NOT NULL,
  quantite INT NOT NULL CHECK (quantite > 0),
  UNIQUE(cart_id, product_id),
  FOREIGN KEY(cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders(
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  date_commande DATETIME NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  statut ENUM(\'en attente\',\'confirmée\',\'en préparation\',\'annulée\') NOT NULL,
  INDEX idx_orders_date (date_commande),
  FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items(
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantite INT NOT NULL,
  prix DECIMAL(10,2) NOT NULL,
  FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY(product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments(
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL UNIQUE,
  mode ENUM(\'en_ligne\',\'livraison\') NOT NULL,
  date_paiement DATETIME,
  montant DECIMAL(10,2) NOT NULL,
  statut ENUM(\'en attente\',\'accepté\',\'refusé\',\'remboursé\',\'annulé\') NOT NULL,
  reference VARCHAR(40) NOT NULL,
  FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS deliveries(
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL UNIQUE,
  adresse VARCHAR(255) NOT NULL,
  ville VARCHAR(80) NOT NULL,
  telephone VARCHAR(20) NOT NULL,
  statut ENUM(\'préparée\',\'expédiée\',\'en livraison\',\'livrée\') NOT NULL DEFAULT \'préparée\',
  date_prevue DATE NOT NULL,
  FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoices(
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL UNIQUE,
  numero VARCHAR(30) NOT NULL UNIQUE,
  date_facture DATE NOT NULL,
  chemin_pdf VARCHAR(255),
  FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reviews(
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  note TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
  commentaire VARCHAR(500),
  created DATETIME NOT NULL,
  UNIQUE(user_id, product_id),
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications(
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message VARCHAR(255) NOT NULL,
  type ENUM(\'stock_bas\',\'nouvelle_commande\',\'statut_commande\') NOT NULL,
  lu TINYINT NOT NULL DEFAULT 0,
  created DATETIME NOT NULL,
  INDEX idx_notifications_user (user_id, lu),
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS jobs(
  id INT AUTO_INCREMENT PRIMARY KEY,
  destinataire VARCHAR(120) NOT NULL,
  sujet VARCHAR(200) NOT NULL,
  corps TEXT NOT NULL,
  statut ENUM(\'en attente\',\'envoyé\',\'échec\') NOT NULL DEFAULT \'en attente\',
  created DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts(
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(120) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created DATETIME NOT NULL,
  INDEX idx_login_email (email, created)
) ENGINE=InnoDB;
',
  'seed.sql' => 'SET NAMES utf8mb4;
USE hanouti;
INSERT INTO categories(nom) VALUES(\'Informatique\'),(\'Téléphones\'),(\'Vêtements\'),(\'Chaussures\'),(\'Maison\'),(\'Sport & Loisirs\');
INSERT INTO products(nom,description,prix,image,category_id,stock) VALUES
(\'Laptop HP 15 pouces\',\'PC portable 8 Go RAM, SSD 256 Go, écran Full HD\',5200,\'assets/products/p01.jpg\',1,12),
(\'Souris sans fil Logitech\',\'Souris ergonomique, batterie longue durée\',189,\'assets/products/p02.jpg\',1,40),
(\'Clavier mécanique RGB\',\'Clavier gamer rétroéclairé, switchs rouges\',450,\'assets/products/p03.jpg\',1,25),
(\'Écran 24 pouces Full HD\',\'Moniteur IPS 75 Hz, HDMI\',1490,\'assets/products/p04.jpg\',1,15),
(\'Smartphone Galaxy 6.5"\',\'128 Go, triple caméra 50 MP, batterie 5000 mAh\',2800,\'assets/products/p05.jpg\',2,20),
(\'Écouteurs Bluetooth\',\'Réduction de bruit, 24 h d\'\'autonomie\',350,\'assets/products/p06.jpg\',2,60),
(\'Montre connectée\',\'Suivi sportif, cardiofréquencemètre, étanche\',690,\'assets/products/p07.jpg\',2,30),
(\'Chargeur rapide 65W\',\'USB-C, compatible tous appareils\',160,\'assets/products/p08.jpg\',2,80),
(\'T-shirt en coton\',\'T-shirt unisexe, 100 % coton, plusieurs tailles\',120,\'assets/products/p09.jpg\',3,100),
(\'Jean slim bleu\',\'Jean stretch confortable, coupe moderne\',320,\'assets/products/p10.jpg\',3,45),
(\'Veste en cuir\',\'Veste classique, doublure intérieure\',950,\'assets/products/p11.jpg\',3,10),
(\'Robe d\'\'été fleurie\',\'Robe légère, parfaite pour la saison chaude\',280,\'assets/products/p12.jpg\',3,22),
(\'Baskets running\',\'Semelle amortissante, légères et respirantes\',540,\'assets/products/p13.jpg\',4,35),
(\'Sneakers blanches\',\'Style urbain, cuir synthétique\',420,\'assets/products/p14.jpg\',4,40),
(\'Sandales confort\',\'Idéales pour l\'\'été, semelle souple\',190,\'assets/products/p15.jpg\',4,50),
(\'Chaussures de ville\',\'Cuir noir, élégance et confort\',680,\'assets/products/p16.jpg\',4,14),
(\'Cafetière électrique\',\'Machine à café 1,2 L, programmable\',390,\'assets/products/p17.jpg\',5,18),
(\'Lampe de bureau LED\',\'Éclairage réglable, port USB\',150,\'assets/products/p18.jpg\',5,33),
(\'Set de casseroles inox\',\'5 pièces, tous feux dont induction\',720,\'assets/products/p19.jpg\',5,12),
(\'Coussin décoratif\',\'Housse en velours, 45x45 cm\',85,\'assets/products/p20.jpg\',5,60),
(\'Tapis de yoga\',\'Antidérapant, épaisseur 6 mm\',110,\'assets/products/p21.jpg\',6,70),
(\'Haltères réglables 20 kg\',\'Paire d\'\'haltères avec disques\',380,\'assets/products/p22.jpg\',6,20),
(\'Ballon de football\',\'Taille 5, cousu main\',130,\'assets/products/p23.jpg\',6,55),
(\'Sac à dos de randonnée\',\'35 L, imperméable, dos ventilé\',310,\'assets/products/p24.jpg\',6,25);

-- Comptes de démonstration (à changer ou supprimer en production)
--   administrateur : admin@hanouti.ma  / Admin1234!
--   client         : client@hanouti.ma / Client1234!
INSERT INTO users(nom,prenom,email,telephone,adresse,password,role) VALUES
(\'Admin\',\'Hanouti\',\'admin@hanouti.ma\',\'0600000000\',\'Siège Hanouti, Casablanca\',\'$2y$10$VIuv2WxOj2qsYCE.w.jfNOWpBft2iOEmeaDVrJUC4Nzq9chVAG/dy\',\'admin\'),
(\'Client\',\'Démo\',\'client@hanouti.ma\',\'0612345678\',\'12 Rue Al Massira, Casablanca\',\'$2y$10$ZCHh1X.K02ragx//VLFiiOvPIPFwx1hBSwtifwt.K7Fq1NqToSFKO\',\'client\');
',
);
