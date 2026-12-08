<?php
require 'config.php';

// ---- Filtres (tous optionnels) ----
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 80) : '';
$c = (int)($_GET['c'] ?? 0);
$sorts = [
    'new'        => ['Nouveautés', 'p.id DESC'],
    'price_asc'  => ['Prix croissant', 'p.prix ASC, p.id DESC'],
    'price_desc' => ['Prix décroissant', 'p.prix DESC, p.id DESC'],
    'rating'     => ['Mieux notés', 'note DESC, p.id DESC'],
    'name'       => ['Nom A–Z', 'p.nom ASC'],
];
$sort = is_string($_GET['sort'] ?? null) && isset($sorts[$_GET['sort']]) ? $_GET['sort'] : 'new';
$min = isset($_GET['min']) && is_numeric($_GET['min']) && $_GET['min'] !== '' ? max(0, (float)$_GET['min']) : null;
$max = isset($_GET['max']) && is_numeric($_GET['max']) && $_GET['max'] !== '' ? max(0, (float)$_GET['max']) : null;
$inStock = !empty($_GET['stock']);

$where = ['p.actif = 1'];
$params = [];
if ($q !== '') {
    $where[] = "(p.nom LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!')";
    $like = '%' . like_escape($q) . '%';
    array_push($params, $like, $like);
}
if ($c)               { $where[] = 'p.category_id = ?'; $params[] = $c; }
if ($min !== null)    { $where[] = 'p.prix >= ?'; $params[] = $min; }
if ($max !== null)    { $where[] = 'p.prix <= ?'; $params[] = $max; }
if ($inStock)         { $where[] = 'p.stock > 0'; }
$whereSql = implode(' AND ', $where);

$total = (int)query("SELECT COUNT(*) FROM products p WHERE $whereSql", $params)->fetchColumn();
[$page, $pages, $offset] = paginate($total, SHOP_PER_PAGE, $_GET['p'] ?? 1);
$products = query("SELECT p.*, cat.nom AS categorie_nom,
        (SELECT AVG(note) FROM reviews r WHERE r.product_id = p.id) AS note,
        (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS nb_avis
    FROM products p LEFT JOIN categories cat ON cat.id = p.category_id
    WHERE $whereSql ORDER BY {$sorts[$sort][1]} LIMIT " . SHOP_PER_PAGE . " OFFSET $offset", $params)->fetchAll();

// Paramètres conservés dans les liens de pagination
$filterParams = array_filter(['q' => $q, 'c' => $c ?: null, 'sort' => $sort !== 'new' ? $sort : null, 'min' => $min, 'max' => $max, 'stock' => $inStock ? 1 : null],
    fn($v) => $v !== null && $v !== '');

// Recherche dynamique : seul le fragment des résultats est renvoyé
if (isset($_GET['partial'])) {
    include '_catalog.php';
    exit;
}

$cats = query('SELECT c.id, c.nom, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.actif = 1) AS n FROM categories c ORDER BY c.nom')->fetchAll();
$heroProducts = query('SELECT p.id, p.nom, p.prix, p.image FROM products p WHERE p.actif = 1 AND p.stock > 0 ORDER BY (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) DESC, p.id DESC LIMIT 3')->fetchAll();
$catIcons = ['informatique' => 'laptop', 'ordinateur' => 'laptop', 'téléphone' => 'phone', 'telephone' => 'phone', 'vêtement' => 'handbag', 'vetement' => 'handbag', 'chaussure' => 'bag-heart', 'maison' => 'house-heart', 'sport' => 'trophy', 'beauté' => 'stars', 'livre' => 'book'];
$catIcon = function (string $name) use ($catIcons): string {
    foreach ($catIcons as $k => $icon) if (mb_stripos($name, $k) !== false) return $icon;
    return 'grid-1x2';
};
$pageDescription = 'Hanouti, votre boutique en ligne : informatique, téléphones, vêtements, chaussures, maison et sport. Votre boutique, votre trésor.';
include 'header.php';
?>
<section class="hero-hn">
  <div class="hero-pattern" aria-hidden="true"></div>
  <div class="hero-copy">
    <span class="eyebrow">Hanouti · <span lang="ar">حانوتي</span></span>
    <h1>Votre boutique,<br><em>votre trésor.</em></h1>
    <p>Le charme du hanout du quartier, avec la simplicité d’une boutique en ligne : une sélection soignée, des prix clairs, une livraison suivie et votre facture en PDF.</p>
    <div class="hero-search">
      <i class="bi bi-search" aria-hidden="true"></i>
      <input type="search" name="q" form="filters" class="form-control" placeholder="Que recherchez-vous ? Essayez « clavier »" value="<?= e($q) ?>" aria-label="Rechercher un produit" autocomplete="off">
      <button class="btn btn-gold" type="submit" form="filters">Rechercher</button>
    </div>
  </div>
  <div class="hero-showcase" aria-label="Produits à la une">
    <svg class="hero-star" viewBox="0 0 100 100" aria-hidden="true"><polygon points="<?= '50.0,4.0 61.5,22.3 82.5,17.5 77.7,38.5 96.0,50.0 77.7,61.5 82.5,82.5 61.5,77.7 50.0,96.0 38.5,77.7 17.5,82.5 22.3,61.5 4.0,50.0 22.3,38.5 17.5,17.5 38.5,22.3' ?>"/></svg>
    <?php foreach ($heroProducts as $n => $hp): ?>
      <a class="hero-card hc<?= $n + 1 ?>" href="product.php?id=<?= (int)$hp['id'] ?>">
        <img src="<?= e(img_src($hp['image'])) ?>" alt="" onerror="this.onerror=null;this.src='assets/placeholder.svg';">
        <span><strong><?= e($hp['nom']) ?></strong><small><?= number_format((float)$hp['prix'], 2, ',', ' ') ?> MAD</small></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="trust-strip" aria-label="Nos engagements">
  <div><i class="bi bi-credit-card-2-front"></i><span><strong>Paiement flexible</strong>En ligne ou à la livraison</span></div>
  <div><i class="bi bi-truck"></i><span><strong>Livraison suivie</strong>Suivez chaque étape</span></div>
  <div><i class="bi bi-file-earmark-pdf"></i><span><strong>Facture PDF</strong>Immédiate à la commande</span></div>
  <div><i class="bi bi-bell"></i><span><strong>Notifications</strong>Site et e-mail</span></div>
</section>


<div class="hn-marquee" aria-hidden="true"><div class="hn-marquee-track">
  <?php for ($r = 0; $r < 2; $r++): ?>
  <span><i class="bi bi-stars"></i>Livraison partout au Maroc</span><span><i class="bi bi-cash-coin"></i>Paiement à la livraison</span>
  <span><i class="bi bi-shield-check"></i>Paiement en ligne sécurisé</span><span><i class="bi bi-file-earmark-pdf"></i>Facture PDF immédiate</span>
  <span><i class="bi bi-arrow-repeat"></i>Annulation avant expédition</span><span><i class="bi bi-star"></i>Avis de clients vérifiés</span>
  <?php endfor; ?>
</div></div>

<section id="categories" class="cat-section">
  <div class="section-heading"><div><div class="section-kicker">Explorer</div><h2 class="section-title">Par catégorie</h2></div></div>
  <div class="cat-tiles">
    <?php foreach ($cats as $k): ?>
      <a class="cat-tile" href="?c=<?= (int)$k['id'] ?>#collection" data-cat-tile="<?= (int)$k['id'] ?>"><i class="bi bi-<?= e($catIcon($k['nom'])) ?>"></i><strong><?= e($k['nom']) ?></strong><small><?= (int)$k['n'] ?> produit<?= $k['n'] > 1 ? 's' : '' ?></small></a>
    <?php endforeach; ?>
  </div>
</section>

<section id="collection">
  <div class="section-heading">
    <div>
      <div class="section-kicker">À découvrir</div>
      <h2 class="section-title">Notre collection</h2>
      <p class="section-subtitle">Trouvez la pièce qui fera la différence.</p>
    </div>
  </div>

  <form id="filters" method="get" action="index.php#collection" class="filters" autocomplete="off">
    <input type="hidden" name="c" value="<?= $c ?: '' ?>">
    <nav class="category-list" aria-label="Filtrer par catégorie">
      <a class="pill <?= !$c ? 'active' : '' ?>" href="?<?= e(http_build_query(array_diff_key($filterParams, ['c' => 1, 'p' => 1]))) ?>#collection" data-cat="">Tout voir</a>
      <?php foreach ($cats as $k): ?>
        <a class="pill <?= $c === (int)$k['id'] ? 'active' : '' ?>" href="?<?= e(http_build_query(array_merge(array_diff_key($filterParams, ['p' => 1]), ['c' => $k['id']]))) ?>#collection" data-cat="<?= (int)$k['id'] ?>"><?= e($k['nom']) ?> <small><?= (int)$k['n'] ?></small></a>
      <?php endforeach; ?>
    </nav>
    <div class="filter-bar">
      <label class="filter-field"><span>Trier par</span>
        <select name="sort" class="form-select form-select-sm"><?php foreach ($sorts as $key => $s): ?><option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($s[0]) ?></option><?php endforeach; ?></select>
      </label>
      <label class="filter-field"><span>Prix min (MAD)</span><input type="number" name="min" min="0" step="10" class="form-control form-control-sm" value="<?= $min !== null ? e($min) : '' ?>" placeholder="0"></label>
      <label class="filter-field"><span>Prix max (MAD)</span><input type="number" name="max" min="0" step="10" class="form-control form-control-sm" value="<?= $max !== null ? e($max) : '' ?>" placeholder="∞"></label>
      <div class="form-check form-switch filter-switch">
        <input class="form-check-input" type="checkbox" role="switch" id="f-stock" name="stock" value="1" <?= $inStock ? 'checked' : '' ?>>
        <label class="form-check-label" for="f-stock">En stock</label>
      </div>
      <a href="index.php#collection" class="filter-reset" data-reset-filters><i class="bi bi-arrow-counterclockwise"></i> Réinitialiser</a>
      <noscript><button class="btn btn-sm btn-primary">Appliquer</button></noscript>
    </div>
  </form>

  <div id="catalog" class="catalog" data-endpoint="index.php">
    <?php include '_catalog.php'; ?>
  </div>
</section>
<?php include 'footer.php'; ?>
