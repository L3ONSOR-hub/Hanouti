<?php
// Régénère install_data.php (copie intégrée de database.sql et seed.sql utilisée par install.php).
// À lancer après toute modification des scripts SQL : php tools/build_install_data.php
$root = dirname(__DIR__);
$data = ['database.sql' => file_get_contents("$root/database.sql"), 'seed.sql' => file_get_contents("$root/seed.sql")];
file_put_contents("$root/install_data.php", "<?php\n// Fichier généré par tools/build_install_data.php : copie de database.sql et seed.sql pour install.php. Ne pas modifier à la main.\nreturn " . var_export($data, true) . ";\n");
echo "install_data.php généré\n";
