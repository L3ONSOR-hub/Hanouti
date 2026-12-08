<?php
// ---------------------------------------------------------------------------
// Configuration, session, sécurité et connexion PDO.
// Les réglages sont enregistrés par install.php dans config.local.php
// (clés possibles : driver, host, port, name, user, pass, file, app_url).
// ---------------------------------------------------------------------------
$db = ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306, 'name' => 'hanouti', 'user' => 'root', 'pass' => '', 'app_url' => ''];
if (is_file(__DIR__ . '/config.local.php')) $db = array_merge($db, require __DIR__ . '/config.local.php');
define('DB_DRIVER', $db['driver'] === 'sqlite' ? 'sqlite' : 'mysql');

error_reporting(E_ALL);
ini_set('display_errors', '0');                 // les erreurs vont dans le journal d'Apache
date_default_timezone_set('Africa/Casablanca');

// Adresse publique du site (liens des e-mails). En production, renseigner app_url dans config.local.php :
// sans cela, l'adresse est déduite de la requête (voir README).
function compute_app_url(array $db) {
    if (!empty($db['app_url'])) return rtrim($db['app_url'], '/');
    $dir = rtrim(str_replace('\\', '/', dirname(PHP_SAPI === 'cli' ? '/' . basename(__DIR__) . '/x' : $_SERVER['SCRIPT_NAME'])), '/.');
    $host = PHP_SAPI === 'cli' ? 'localhost' : ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[a-z0-9.\-]+(:\d{1,5})?$/i', $host)) $host = 'localhost';
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}
define('APP_URL', compute_app_url($db));
// E-mails (PHPMailer). Pour Mailtrap : 'mail' => ['host' => 'sandbox.smtp.mailtrap.io', 'port' => 2525, 'user' => '…', 'pass' => '…']
define('MAIL_CONFIG', array_merge(['host' => '', 'port' => 2525, 'user' => '', 'pass' => '', 'secure' => '', 'from' => 'boutique@hanouti.ma'], (array)($db['mail'] ?? [])));
// Bibliothèques installées avec Composer (PHPMailer, Dompdf) : dossier vendor/ fourni avec le projet
require __DIR__ . '/vendor/autoload.php';

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
} else {
    $_SESSION = [];
}

function is_ajax() { return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'; }

// Erreur inattendue : page claire pour l'utilisateur, détail dans le journal
set_exception_handler(function ($e) {
    error_log((string)$e);
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $e->getMessage() . PHP_EOL); exit(1); }
    if (!headers_sent()) http_response_code(500);
    if (is_ajax()) {
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['ok' => false, 'message' => 'Une erreur est survenue. Réessayez dans un instant.']));
    }
    exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Erreur · Hanouti</title>'
       . '<body style="font-family:system-ui,sans-serif;background:#f7f5f0;color:#211f1b;display:grid;place-items:center;min-height:100vh;margin:0;text-align:center">'
       . '<div><h1 style="font-family:Georgia,serif">Une erreur est survenue</h1><p>Nous n’avons pas pu traiter votre demande. Réessayez dans un instant.</p>'
       . '<p><a href="index.php" style="color:#927447">Retour à la boutique</a></p></div>');
});

try {
    if (DB_DRIVER === 'sqlite') {
        $pdo = new PDO('sqlite:' . $db['file'], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $pdo = new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    if (PHP_SAPI !== 'cli' && is_file(__DIR__ . '/install.php') && !is_file(__DIR__ . '/install.lock')) { header('Location: install.php'); exit; }
    if (!headers_sent()) http_response_code(503);
    exit('Base de données indisponible. Vérifiez que MySQL est démarré.');
}

require __DIR__ . '/functions.php';

// v9 : les bases déjà installées passent automatiquement des dessins (.svg) aux vraies photos (.jpg), une seule fois.
$photosFlag = __DIR__ . '/uploads/.photos_v9';
if (!is_file($photosFlag) && is_file(__DIR__ . '/assets/products/p01.jpg')) {
    try {
        $pdo->exec("UPDATE products SET image = REPLACE(image, '.svg', '.jpg') WHERE image LIKE 'assets/products/p__.svg'");
        @file_put_contents($photosFlag, date('c'));
    } catch (PDOException $e) { error_log($e->getMessage()); }
}

// Toute requête POST doit contenir un jeton CSRF valide (champ de formulaire ou en-tête pour les appels AJAX)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        if (is_ajax()) json_out(['ok' => false, 'message' => 'Session expirée. Rechargez la page.'], 403);
        http_response_code(403);
        exit('Requête invalide. Rechargez la page et réessayez.');
    }
}
