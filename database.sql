CREATE DATABASE IF NOT EXISTS hanouti CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hanouti;

CREATE TABLE IF NOT EXISTS users(
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(60) NOT NULL,
  prenom VARCHAR(60) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  telephone VARCHAR(20),
  adresse VARCHAR(255),
  password VARCHAR(255) NOT NULL,
  role ENUM('client','admin') NOT NULL DEFAULT 'client',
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
  statut ENUM('en attente','confirmée','en préparation','annulée') NOT NULL,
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
  mode ENUM('en_ligne','livraison') NOT NULL,
  date_paiement DATETIME,
  montant DECIMAL(10,2) NOT NULL,
  statut ENUM('en attente','accepté','refusé','remboursé','annulé') NOT NULL,
  reference VARCHAR(40) NOT NULL,
  FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS deliveries(
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL UNIQUE,
  adresse VARCHAR(255) NOT NULL,
  ville VARCHAR(80) NOT NULL,
  telephone VARCHAR(20) NOT NULL,
  statut ENUM('préparée','expédiée','en livraison','livrée') NOT NULL DEFAULT 'préparée',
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
  type ENUM('stock_bas','nouvelle_commande','statut_commande') NOT NULL,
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
  statut ENUM('en attente','envoyé','échec') NOT NULL DEFAULT 'en attente',
  created DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts(
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(120) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created DATETIME NOT NULL,
  INDEX idx_login_email (email, created)
) ENGINE=InnoDB;
