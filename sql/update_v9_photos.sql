-- Hanouti v9 : remplace les dessins des produits de démonstration par les vraies photos.
-- Facultatif : le site le fait tout seul à la première visite (fichier uploads/.photos_v9).
UPDATE products SET image = REPLACE(image, '.svg', '.jpg') WHERE image LIKE 'assets/products/p__.svg';
