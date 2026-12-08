<?php
require 'config.php';
// Crédits des photos de démonstration (licences libres, Wikimedia Commons). Détails : docs/CREDITS_PHOTOS.md
$photos = [
    ['p01', 'Laptop HP 15 pouces', 'HP Laptop Notebook.png', 'Walkercaki12', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:HP_Laptop_Notebook.png'],
    ['p02', 'Souris sans fil Logitech', 'Logitech wireless mouse M310t 20150621 face.jpg', 'MiNe', 'CC BY 2.0', 'https://commons.wikimedia.org/wiki/File:Logitech_wireless_mouse_M310t_20150621_face.jpg'],
    ['p03', 'Clavier mécanique RGB', 'Lingbao JIGUANSHI Mechanical Gaming Keyboard.jpg', 'Morn', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Lingbao_JIGUANSHI_Mechanical_Gaming_Keyboard.jpg'],
    ['p04', 'Écran 24 pouces Full HD', 'Monitor of mac.jpg', 'Luke Chesser (Unsplash)', 'CC0', 'https://commons.wikimedia.org/wiki/File:Monitor_of_mac.jpg'],
    ['p05', 'Smartphone Galaxy 6.5"', 'Samsung Galaxy S.jpg', '彭嘉傑', 'CC BY 2.5', 'https://commons.wikimedia.org/wiki/File:Samsung_Galaxy_S.jpg'],
    ['p06', 'Écouteurs Bluetooth', 'Pixel Buds Pro & 2017, open cases.jpg', 'Mliu92', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:Pixel_Buds_Pro_%26_2017,_open_cases.jpg'],
    ['p07', 'Montre connectée', 'Huawei Smartwatch Fit 2.jpg', 'D Eaketts', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Huawei_Smartwatch_Fit_2.jpg'],
    ['p08', 'Chargeur rapide 65W', 'Lazos GaN Charger 30W L-AC-G30.jpg', 'Qurren', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Lazos_GaN_Charger_30W_L-AC-G30.jpg'],
    ['p09', 'T-shirt en coton', 'Guy in blue t-shirt cropped smaller.jpg', 'Autumn Goodman (Unsplash)', 'CC0', 'https://commons.wikimedia.org/wiki/File:Guy_in_blue_t-shirt_cropped_smaller.jpg'],
    ['p10', 'Jean slim bleu', 'Skinny Jeans (Unsplash).jpg', 'Pete Bellis (Unsplash)', 'CC0', 'https://commons.wikimedia.org/wiki/File:Skinny_Jeans_(Unsplash).jpg'],
    ['p11', 'Veste en cuir', 'Confidence is key (unsplash).jpg', 'Dami Adebayo (Unsplash)', 'CC0', 'https://commons.wikimedia.org/wiki/File:Confidence_is_key_(unsplash).jpg'],
    ['p12', 'Robe d\'été fleurie', 'Summer dress (5634765615).jpg', 'USAID Africa Bureau', 'Domaine public', 'https://commons.wikimedia.org/wiki/File:Summer_dress_(5634765615).jpg'],
    ['p13', 'Baskets running', 'Aarhus, Denmark (Unsplash t1sTHYjSN10).jpg', 'Kristian Olsen (Unsplash)', 'CC0', 'https://commons.wikimedia.org/wiki/File:Aarhus,_Denmark_(Unsplash_t1sTHYjSN10).jpg'],
    ['p14', 'Sneakers blanches', 'Converse Jack Purcell sneakers on white canvas.jpg', 'Mizael Contreras', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Converse_Jack_Purcell_sneakers_on_white_canvas.jpg'],
    ['p15', 'Sandales confort', 'Living in green (Unsplash).jpg', 'michael (Unsplash)', 'CC0', 'https://commons.wikimedia.org/wiki/File:Living_in_green_(Unsplash).jpg'],
    ['p16', 'Chaussures de ville', 'Samuel Windsor oxford shoe.jpg', 'Matt at Samuel Windsor', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Samuel_Windsor_oxford_shoe.jpg'],
    ['p17', 'Cafetière électrique', 'Krups koffiezetapparaat van Van Nelle, zwart, objectnr 90899-A-B.JPG', 'Museum Rotterdam', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:Krups_koffiezetapparaat_van_Van_Nelle,_zwart,_objectnr_90899-A-B.JPG'],
    ['p18', 'Lampe de bureau LED', 'A desk lamp.jpg', 'AirbusA330772673', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:A_desk_lamp.jpg'],
    ['p19', 'Set de casseroles inox', 'All-Clad Copper Core pots.jpeg', 'Didriks (Cambridge, MA, USA)', 'CC BY 2.0', 'https://commons.wikimedia.org/wiki/File:All-Clad_Copper_Core_pots.jpeg'],
    ['p20', 'Coussin décoratif', 'Cat with window in wooster (Unsplash).jpg', 'Nathan Fertig (Unsplash)', 'CC0', 'https://commons.wikimedia.org/wiki/File:Cat_with_window_in_wooster_(Unsplash).jpg'],
    ['p21', 'Tapis de yoga', 'Yoga mat.jpg', 'Gausanchennai', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Yoga_mat.jpg'],
    ['p22', 'Haltères réglables 20 kg', 'Kurzhanteln 2 x 15 kg 2v2.jpg', 'Singlespeedfahrer', 'CC0', 'https://commons.wikimedia.org/wiki/File:Kurzhanteln_2_x_15_kg_2v2.jpg'],
    ['p23', 'Ballon de football', 'Soccer ball on grass.jpg', 'Speedrunz', 'CC BY 4.0', 'https://commons.wikimedia.org/wiki/File:Soccer_ball_on_grass.jpg'],
    ['p24', 'Sac à dos de randonnée', 'A backpack with trekking poles and shoes.jpg', 'SGrabarczuk (WMF)', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:A_backpack_with_trekking_poles_and_shoes.jpg'],
];
$pageTitle = 'Crédits photos';
include 'header.php'; ?>
<section class="profile-page-head"><span class="section-kicker">Transparence</span><h1>Crédits photos</h1><p>Les photos des produits de démonstration proviennent de Wikimedia Commons, sous licences libres. Elles sont recadrées (4:3) et stockées sur le site.</p></section>
<div class="credits-grid">
<?php foreach ($photos as [$f, $produit, $titre, $auteur, $licence, $url]): ?>
  <figure class="credit-card">
    <img src="assets/products/<?= e($f) ?>.jpg" alt="<?= e($produit) ?>" loading="lazy">
    <figcaption><strong><?= e($produit) ?></strong><span><a href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($titre) ?></a></span><span><?= e($auteur) ?> · <em><?= e($licence) ?></em></span></figcaption>
  </figure>
<?php endforeach; ?>
</div>
<p class="credits-note">Les marques visibles sur certaines photos appartiennent à leurs propriétaires. Projet pédagogique, sans lien avec ces marques.</p>
<?php include 'footer.php'; ?>
