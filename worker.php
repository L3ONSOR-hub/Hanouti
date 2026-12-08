<?php
// Envoie les e-mails en attente. Lancer en ligne de commande : php worker.php
// (ou depuis l'administration, onglet « E-mails »). À planifier toutes les minutes avec cron / le Planificateur de tâches.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/config.php';
foreach (process_mail_queue() as $r) echo "#{$r['id']} {$r['to']} : " . ($r['ok'] ? 'envoyé' : 'échec') . PHP_EOL;
