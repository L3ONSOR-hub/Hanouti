<?php require 'config.php'; require 'invoice_lib.php';
$me = need_login();
ensure_invoice_path_column();
$o = query('SELECT o.id, o.user_id, f.numero, f.chemin_pdf FROM orders o JOIN invoices f ON f.order_id = o.id WHERE o.id = ?', [(int)($_GET['id'] ?? 0)])->fetch();
// Un client ne voit que ses propres factures
if (!$o || ($me['role'] !== 'admin' && (int)$o['user_id'] !== (int)$me['id'])) { http_response_code(404); exit('Facture introuvable.'); }

$path = $o['chemin_pdf'];
if (!$path || !is_file(__DIR__ . '/' . $path)) $path = generate_invoice_pdf($o['id']);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $o['numero'] . '.pdf"');
header('Content-Length: ' . filesize(__DIR__ . '/' . $path));
header('X-Content-Type-Options: nosniff');
readfile(__DIR__ . '/' . $path);
