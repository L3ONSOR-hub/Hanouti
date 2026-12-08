<?php
const ORDER_STATUSES = ['en attente', 'confirmée', 'en préparation', 'annulée'];
const DELIVERY_STATUSES = ['préparée', 'expédiée', 'en livraison', 'livrée'];
const VAT_RATE = 0.20;          // TVA marocaine : les prix affichés sont TTC
const SHOP_PER_PAGE = 12;

// ---------- Utilitaires généraux ----------
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return number_format((float)$n, 2, ',', ' ') . ' MAD'; }
function now() { return date('Y-m-d H:i:s'); }
function redirect($url) { header('Location: ' . $url); exit; }
function flash($message, $type = 'success') { $_SESSION['flash'] = [$message, $type]; }

// Champ de formulaire en texte (refuse les tableaux envoyés à la place d'une chaîne)
function post($key) { $v = $_POST[$key] ?? ''; return is_string($v) ? trim($v) : ''; }

function json_out(array $data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_field() { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }

// ---------- Base de données ----------
function query($sql, array $params = []) {
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st;
}
// Verrou de lignes (MySQL/InnoDB). SQLite, utilisé uniquement pour les tests, n'en a pas besoin.
function lock_clause() { return DB_DRIVER === 'mysql' ? ' FOR UPDATE' : ''; }
// Échappe % et _ dans une recherche LIKE (à utiliser avec ESCAPE '!')
function like_escape($s) { return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s); }

// ---------- Pagination ----------
function paginate($total, $perPage, $page) {
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, (int)$page), $pages);
    return [$page, $pages, ($page - 1) * $perPage];
}
function pagination_html($page, $pages, array $params = [], $attr = '') {
    if ($pages <= 1) return '';
    $link = function ($n, $label, $active = false, $disabled = false) use ($params, $attr) {
        $href = '?' . http_build_query(array_merge($params, ['p' => $n]));
        return '<li class="page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '') . '"><a class="page-link" ' . $attr
            . ' href="' . e($href) . '"' . ($active ? ' aria-current="page"' : '') . '>' . $label . '</a></li>';
    };
    $html = '<nav aria-label="Pagination"><ul class="pagination kz-pagination justify-content-center">';
    $html .= $link($page - 1, '<i class="bi bi-chevron-left"></i>', false, $page <= 1);
    for ($n = 1; $n <= $pages; $n++) {
        if ($n === 1 || $n === $pages || abs($n - $page) <= 2) $html .= $link($n, $n, $n === $page);
        elseif (abs($n - $page) === 3) $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
    }
    return $html . $link($page + 1, '<i class="bi bi-chevron-right"></i>', false, $page >= $pages) . '</ul></nav>';
}

// ---------- Utilisateur courant ----------
// Relu en base (une fois par requête) : un changement de rôle ou une désactivation est immédiat
function user() {
    static $cache = false, $cacheId = null;
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) return null;
    if ($cache !== false && $cacheId === $id) return $cache;
    $cacheId = $id;
    return $cache = query('SELECT id, nom, prenom, email, telephone, adresse, role FROM users WHERE id = ? AND actif = 1', [$id])->fetch() ?: null;
}
// Adresse relative sûre vers laquelle revenir après la connexion
function safe_next($next) {
    return is_string($next) && preg_match('/^[a-z0-9_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/i', $next) ? $next : 'index.php';
}
function current_next() {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        return safe_next(basename($_SERVER['SCRIPT_NAME']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    }
    $ref = parse_url($_SERVER['HTTP_REFERER'] ?? '');
    return safe_next(basename($ref['path'] ?? '') . (!empty($ref['query']) ? '?' . $ref['query'] : ''));
}
function need_login() {
    $u = user();
    if ($u) return $u;
    $url = 'login.php?next=' . urlencode(current_next());
    if (is_ajax()) json_out(['ok' => false, 'login' => $url, 'message' => 'Connectez-vous pour continuer.'], 401);
    flash('Connectez-vous pour continuer.', 'warning');
    redirect($url);
}
function need_admin() {
    $u = need_login();
    if ($u['role'] !== 'admin') abort(403, 'Accès réservé à l’administrateur.');
    return $u;
}
// Page d'erreur dans le gabarit du site
function abort($code, $message) {
    if (is_ajax()) json_out(['ok' => false, 'message' => $message], $code);
    http_response_code($code);
    $titles = [403 => 'Accès refusé', 404 => 'Page introuvable'];
    $title = $titles[$code] ?? 'Erreur';
    include __DIR__ . '/header.php';
    echo '<div class="empty-state"><i class="bi bi-compass"></i><h1 class="h3 mt-3">' . e($title) . '</h1><p>' . e($message) . '</p><a href="index.php" class="btn btn-primary">Retour à la boutique</a></div>';
    include __DIR__ . '/footer.php';
    exit;
}
function is_local_request() { return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true); }

// ---------- Protection contre les tentatives de connexion répétées ----------
function ensure_login_table() {
    static $done = false;
    if ($done) return;
    $done = true;
    global $pdo;
    $pk = DB_DRIVER === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (id $pk, email VARCHAR(120) NOT NULL, ip VARCHAR(45) NOT NULL, created DATETIME NOT NULL)");
}
function client_ip() { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }
function login_blocked($email) {
    ensure_login_table();
    $since = date('Y-m-d H:i:s', time() - 900);
    $byEmail = (int)query('SELECT COUNT(*) FROM login_attempts WHERE created > ? AND email = ?', [$since, mb_strtolower($email)])->fetchColumn();
    $byIp = (int)query('SELECT COUNT(*) FROM login_attempts WHERE created > ? AND ip = ?', [$since, client_ip()])->fetchColumn();
    return $byEmail >= 5 || $byIp >= 25;
}
function login_failed($email) {
    ensure_login_table();
    query('INSERT INTO login_attempts (email, ip, created) VALUES (?, ?, ?)', [mb_strtolower($email), client_ip(), now()]);
    query('DELETE FROM login_attempts WHERE created < ?', [date('Y-m-d H:i:s', time() - 86400)]);
}
function login_ok($email) { ensure_login_table(); query('DELETE FROM login_attempts WHERE email = ?', [mb_strtolower($email)]); }

// ---------- Observateurs (patron Observer) ----------
// Un événement (ex. « notification ») est diffusé à tous les écouteurs inscrits avec on().
// La notification dans le site et l'e-mail sont ainsi découplés : on peut ajouter un canal (SMS…) sans toucher au reste.
$GLOBALS['hn_listeners'] = [];
function on($event, callable $listener) { $GLOBALS['hn_listeners'][$event][] = $listener; }
function emit($event, array $data) { foreach ($GLOBALS['hn_listeners'][$event] ?? [] as $listener) $listener($data); }

// ---------- Notifications et e-mails (file d'attente traitée par worker.php ou par l'administration) ----------
function queue_mail($to, $subject, $body) {
    query('INSERT INTO jobs (destinataire, sujet, corps, created) VALUES (?, ?, ?, ?)', [$to, $subject, $body, now()]);
}
/** Crée la notification dans le site, puis prévient les observateurs (envoi d'e-mail…). */
function notify($userId, $type, $message) {
    query('INSERT INTO notifications (user_id, message, type, created) VALUES (?, ?, ?, ?)', [$userId, $message, $type, now()]);
    emit('notification', ['user_id' => (int)$userId, 'type' => $type, 'message' => $message]);
}
function notify_admins($type, $message) {
    foreach (query("SELECT id FROM users WHERE role = 'admin' AND actif = 1")->fetchAll() as $admin) {
        notify($admin['id'], $type, $message);
    }
}
// Observateur « e-mail » : met l'e-mail en file d'attente (la commande n'attend pas l'envoi SMTP)
on('notification', function (array $n) {
    $email = query('SELECT email FROM users WHERE id = ? AND actif = 1', [$n['user_id']])->fetchColumn();
    if ($email) queue_mail($email, 'Hanouti : ' . $n['message'], $n['message'] . "\n\nRendez-vous sur votre espace : " . APP_URL);
});

/** Envoie un e-mail avec PHPMailer : SMTP (Mailtrap pour les tests) si configuré, sinon mail() de PHP. */
function send_mail($to, $subject, $text) {
    $cfg = MAIL_CONFIG;
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->CharSet = 'UTF-8';
    if (!empty($cfg['host'])) {
        $mail->isSMTP();
        $mail->Host = $cfg['host'];
        $mail->Port = (int)($cfg['port'] ?? 2525);
        $mail->SMTPAuth = !empty($cfg['user']);
        $mail->Username = (string)($cfg['user'] ?? '');
        $mail->Password = (string)($cfg['pass'] ?? '');
        if (!empty($cfg['secure'])) $mail->SMTPSecure = $cfg['secure'];
        $mail->Timeout = 15;
    } else {
        $mail->isMail();
    }
    $mail->setFrom($cfg['from'] ?? 'boutique@hanouti.ma', 'Hanouti');
    $mail->addAddress($to);
    $mail->Subject = $subject;
    $mail->isHTML(true);
    $paragraphs = implode('', array_map(fn($l) => '<p style="margin:0 0 12px">' . preg_replace('#(https?://\S+)#', '<a href="$1" style="color:#0f6b57">$1</a>', e($l)) . '</p>', array_filter(explode("\n", $text), 'strlen')));
    $mail->Body = '<div style="background:#f7f5f0;padding:24px;font-family:Arial,sans-serif;color:#211f1b">'
        . '<div style="max-width:560px;margin:0 auto;background:#fff;border-top:4px solid #c9a24b">'
        . '<div style="background:#0c3d33;padding:18px 24px;color:#f6efdc;font:700 22px Georgia,serif">Hanouti <span style="color:#c9a24b;font:12px Arial">Votre boutique, votre trésor</span></div>'
        . '<div style="padding:24px;font-size:15px;line-height:1.5">' . $paragraphs . '</div>'
        . '<div style="padding:12px 24px;font-size:12px;color:#5e6b66;border-top:1px solid #eee">Projet pédagogique : aucune transaction réelle.</div></div></div>';
    $mail->AltBody = $text;
    $mail->send();
    return true;
}

/** Envoie les e-mails en attente et retourne le détail de l'envoi. */
function process_mail_queue($limit = 50) {
    $report = [];
    foreach (query("SELECT * FROM jobs WHERE statut = 'en attente' ORDER BY id LIMIT " . (int)$limit)->fetchAll() as $job) {
        $error = '';
        try { $ok = send_mail($job['destinataire'], $job['sujet'], $job['corps']); }
        catch (Throwable $e) { $ok = false; $error = $e->getMessage(); error_log('E-mail #' . $job['id'] . ' : ' . $error); }
        query('UPDATE jobs SET statut = ? WHERE id = ?', [$ok ? 'envoyé' : 'échec', $job['id']]);
        $report[] = ['id' => $job['id'], 'to' => $job['destinataire'], 'ok' => $ok, 'error' => $error];
    }
    return $report;
}

// ---------- Panier (tables carts / cart_items) ----------
function cart_id($userId) {
    $id = query('SELECT id FROM carts WHERE user_id = ?', [$userId])->fetchColumn();
    if ($id) return (int)$id;
    global $pdo;
    query('INSERT INTO carts (user_id) VALUES (?)', [$userId]);
    return (int)$pdo->lastInsertId();
}
function cart_lines($userId) {
    return query('SELECT p.id, p.nom, p.prix, p.image, p.stock, p.actif, ci.quantite
                  FROM carts c JOIN cart_items ci ON ci.cart_id = c.id JOIN products p ON p.id = ci.product_id
                  WHERE c.user_id = ? ORDER BY ci.id', [$userId])->fetchAll();
}
function cart_total(array $lines) {
    $total = 0;
    foreach ($lines as $l) $total += $l['prix'] * $l['quantite'];
    return round($total, 2);
}
function cart_count($userId) {
    return (int)query('SELECT COALESCE(SUM(ci.quantite), 0) FROM carts c JOIN cart_items ci ON ci.cart_id = c.id WHERE c.user_id = ?',
        [$userId])->fetchColumn();
}
/** État du panier envoyé au navigateur après chaque action AJAX. */
function cart_payload($userId) {
    $lines = cart_lines($userId);
    $subs = [];
    foreach ($lines as $l) $subs[$l['id']] = ['qty' => (int)$l['quantite'], 'sub' => money($l['prix'] * $l['quantite'])];
    $total = cart_total($lines);
    return ['count' => cart_count($userId), 'total' => money($total), 'vat' => money($total - $total / (1 + VAT_RATE)), 'lines' => $subs, 'empty' => !$lines];
}

// ---------- Téléphone : 10 chiffres commençant par 06 ou 07 ----------
const PHONE_ERROR = 'Téléphone invalide : 10 chiffres commençant par 06 ou 07.';
function valid_phone($phone) { return (bool)preg_match('/^0[67][0-9]{8}$/D', (string)$phone); }
function phone_attributes() {
    return 'type="tel" inputmode="numeric" pattern="0[67][0-9]{8}" minlength="10" maxlength="10" data-phone title="10 chiffres commençant par 06 ou 07"';
}

// ---------- Aides d'affichage ----------
function img_src($image) { return $image ?: 'assets/placeholder.svg'; }
function stars_html($avg) {
    $full = (int)round($avg);
    return '<span class="stars" aria-label="' . number_format((float)$avg, 1, ',', '') . ' sur 5">' . str_repeat('★', $full) . str_repeat('☆', 5 - $full) . '</span>';
}
function stock_label($stock) {
    $stock = (int)$stock;
    if ($stock > 5) return '<span class="stock-label"><i class="bi bi-check2-circle me-1"></i>En stock</span>';
    if ($stock > 0) return '<span class="stock-label low"><i class="bi bi-exclamation-circle me-1"></i>Plus que ' . $stock . '</span>';
    return '<span class="stock-label out"><i class="bi bi-x-circle me-1"></i>Épuisé</span>';
}
function badge($status) {
    $map = ['en attente' => 'pending', 'confirmée' => 'confirmed', 'en préparation' => 'preparing', 'annulée' => 'cancelled',
            'accepté' => 'ok', 'refusé' => 'cancelled', 'remboursé' => 'refunded', 'annulé' => 'cancelled',
            'préparée' => 'preparing', 'expédiée' => 'shipped', 'en livraison' => 'shipping', 'livrée' => 'delivered',
            'envoyé' => 'ok', 'échec' => 'cancelled'];
    return '<span class="kz-badge kz-' . ($map[$status] ?? 'pending') . '">' . e($status) . '</span>';
}
function format_date($datetime, $withTime = true) {
    $t = strtotime((string)$datetime);
    return $t ? date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $t) : '';
}

// Champ mot de passe avec bouton « afficher » ; $meter = true ajoute l'indicateur de robustesse
function password_input($name, $label, $meter = false, $autocomplete = 'new-password', $id = null) {
    $id = $id ?: $name;
    return '<div class="mb-3"><label class="form-label" for="' . e($id) . '">' . e($label) . '</label>'
        . '<div class="input-eye"><input id="' . e($id) . '" type="password" name="' . e($name) . '" class="form-control" minlength="8" required autocomplete="' . e($autocomplete) . '"' . ($meter ? ' data-strength' : '') . '>'
        . '<button type="button" class="eye" data-toggle-password aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button></div>'
        . ($meter ? '<div class="strength" aria-hidden="true"><i></i><i></i><i></i><i></i></div><small class="strength-text text-muted"></small>' : '') . '</div>';
}

// Paramètre GET en texte (jamais un tableau)
function post_or_get($key) { $v = $_GET[$key] ?? ''; return is_string($v) ? trim($v) : ''; }
