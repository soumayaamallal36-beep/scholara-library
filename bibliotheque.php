<?php
require_once 'config.php';
session_start();
requireLogin();

/* ── Colonnes books (éviter erreurs si price / published_at absents) ── */
$bookCols = array();
try {
    foreach ($pdo->query('SHOW COLUMNS FROM books')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $bookCols[$row['Field']] = true;
    }
} catch (Exception $e) {
    $bookCols = array();
}
$hasPrice = isset($bookCols['price']);
$hasPublished = isset($bookCols['published_at']);

/* ── Entrées GET (noms inchangés + extensions) ── */
$category    = isset($_GET['category']) ? trim($_GET['category']) : '';
$genre       = isset($_GET['genre']) ? trim($_GET['genre']) : '';
$author      = isset($_GET['author']) ? trim($_GET['author']) : '';
$search      = isset($_GET['search']) ? trim($_GET['search']) : '';
$rating_min  = isset($_GET['rating_min']) ? trim($_GET['rating_min']) : '';
$year        = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$price_band  = isset($_GET['price']) ? trim($_GET['price']) : '';
$sort        = isset($_GET['sort']) ? trim($_GET['sort']) : 'new';
$page        = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage     = 12;
$offset      = ($page - 1) * $perPage;

$allowedSort = array(
    'new'        => 'created_at DESC',
    'rating'     => 'rating DESC, created_at DESC',
    'title'      => 'title ASC',
    'title_desc' => 'title DESC',
    'price_asc'  => $hasPrice ? 'CAST(price AS DECIMAL(10,2)) ASC' : 'rating DESC, created_at DESC',
    'price_desc' => $hasPrice ? 'CAST(price AS DECIMAL(10,2)) DESC' : 'rating DESC, created_at DESC',
);
if (!isset($allowedSort[$sort])) {
    $sort = 'new';
}
$orderSql = $allowedSort[$sort];

$allowedPrice = array('free', 'lt10', '10to20', 'gt20');
if ($price_band !== '' && !in_array($price_band, $allowedPrice, true)) {
    $price_band = '';
}

$rayon = $genre !== '' ? $genre : $category;

/* ── WHERE + params (identiques count / list) ── */
$w    = array('1=1');
$params = array();

if ($rayon !== '') {
    $w[]      = 'genre = ?';
    $params[] = $rayon;
}
if ($author !== '') {
    $w[]      = 'author = ?';
    $params[] = $author;
}
if ($search !== '') {
    $w[] = '(title LIKE ? OR author LIKE ? OR genre LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($rating_min !== '' && is_numeric($rating_min)) {
    $w[]      = 'rating >= ?';
    $params[] = (float)$rating_min;
}
if ($year > 0) {
    if ($hasPublished) {
        $w[] = 'IFNULL(YEAR(published_at), YEAR(created_at)) = ?';
    } else {
        $w[] = 'YEAR(created_at) = ?';
    }
    $params[] = $year;
}
if ($price_band !== '' && $hasPrice) {
    if ($price_band === 'free') {
        $w[] = '(price IS NULL OR price = 0)';
    } elseif ($price_band === 'lt10') {
        $w[] = 'price > 0 AND price < 10';
    } elseif ($price_band === '10to20') {
        $w[] = 'price >= 10 AND price < 20';
    } elseif ($price_band === 'gt20') {
        $w[] = 'price >= 20';
    }
}

$whereSql = implode(' AND ', $w);

$sqlCount = 'SELECT COUNT(*) FROM books WHERE ' . $whereSql;
$sqlList  = 'SELECT * FROM books WHERE ' . $whereSql . ' ORDER BY ' . $orderSql . ' LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

$stmtC = $pdo->prepare($sqlCount);
$stmtC->execute($params);
$total = (int)$stmtC->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$stmt = $pdo->prepare($sqlList);
$stmt->execute($params);
$books = $stmt->fetchAll();

/* ── Données sidebar (dynamiques) ── */
$cats = $pdo->query('SELECT * FROM categories ORDER BY sort_order, name')->fetchAll();

$authorsSidebar = $pdo->query("
    SELECT a.id, a.nom AS author, COUNT(b.id) AS c
    FROM auteurs a
    INNER JOIN books b ON b.id_auteur = a.id
    GROUP BY a.id
    ORDER BY c DESC, a.nom ASC
    LIMIT 28
")->fetchAll();
$genresSidebar = $pdo->query("
    SELECT genre, COUNT(*) AS c
    FROM books
    WHERE genre IS NOT NULL AND TRIM(genre) <> ''
    GROUP BY genre
    ORDER BY genre ASC
")->fetchAll();

$yearCol = $hasPublished ? 'IFNULL(YEAR(published_at), YEAR(created_at))' : 'YEAR(created_at)';
try {
    $yearsSidebar = $pdo->query("
        SELECT DISTINCT $yearCol AS y
        FROM books
        WHERE $yearCol IS NOT NULL AND $yearCol > 0
        ORDER BY y DESC
        LIMIT 18
    ")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $yearsSidebar = array();
}

$genreCountsMap = array();
foreach ($pdo->query('SELECT genre, COUNT(*) AS c FROM books WHERE genre IS NOT NULL AND TRIM(genre) <> \'\' GROUP BY genre')->fetchAll() as $gr) {
    $genreCountsMap[$gr['genre']] = (int)$gr['c'];
}

/* ── État courant pour URLs ── */
$bibState = array();
if ($category !== '') {
    $bibState['category'] = $category;
}
if ($genre !== '') {
    $bibState['genre'] = $genre;
}
if ($author !== '') {
    $bibState['author'] = $author;
}
if ($search !== '') {
    $bibState['search'] = $search;
}
if ($rating_min !== '') {
    $bibState['rating_min'] = $rating_min;
}
if ($year > 0) {
    $bibState['year'] = (string)$year;
}
if ($price_band !== '') {
    $bibState['price'] = $price_band;
}
if ($sort !== '' && $sort !== 'new') {
    $bibState['sort'] = $sort;
}

function bib_href(array $base, array $overrides = array()) {
    $q = array_merge($base, $overrides);
    $pairs = array();
    foreach ($q as $k => $v) {
        if ($v === '' || $v === null) {
            continue;
        }
        if ($k === 'page' && (int)$v < 2) {
            continue;
        }
        $pairs[] = rawurlencode($k) . '=' . rawurlencode((string)$v);
    }
    return 'bibliotheque.php' . ($pairs ? '?' . implode('&', $pairs) : '');
}

/* ── Titre & description catégorie (colonne droite) ── */
$catTitle = 'Toute la librairie';
$catDesc  = 'Parcourez le catalogue numérique : romans, essais, manuels et ressources académiques. Utilisez les filtres pour affiner par auteur, note, année ou tarif.';
if ($rayon !== '') {
    $catTitle = $rayon;
    $catDesc  = 'Découvrez les titres du rayon « ' . $rayon . ' ». ' . (int)$total . ' ouvrage(s) correspondent à vos critères actuels.';
    $stMeta = $pdo->prepare('SELECT * FROM categories WHERE name = ? LIMIT 1');
    $stMeta->execute(array($rayon));
    $metaCat = $stMeta->fetch();
    if ($metaCat && !empty($metaCat['description'])) {
        $catDesc = $metaCat['description'];
    }
}

$activePage  = 'library';
$lnNavActive = 'lib';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Librairie — <?php echo e(defined('APP_NAME') ? APP_NAME : 'Scholara'); ?></title>
    <link rel="stylesheet" href="css/stylee.css">
    <link rel="stylesheet" href="css/librinova-user.css">
</head>
<body class="ln-store ln-lib-biblio">
<?php include 'includes/librinova_header.php'; ?>

<div class="ln-page-wrap">
    <div class="main">
        <div class="content-area ln-content ln-lib-outer">

            <div class="ln-lib-wrap">
                <aside class="ln-lib-sidebar" id="lnLibSidebar">
                    <h3>Catégories</h3>
                    <ul class="ln-lib-filter-list">
                        <li><a class="<?php echo ($rayon === '' && $category === '' && $genre === '') ? 'is-active' : ''; ?>" href="<?php echo e(bib_href(array(), array('category' => '', 'genre' => '', 'page' => 1))); ?>">Toutes les catégories</a></li>
                        <?php foreach ($cats as $c): ?>
                            <?php
                            $isCat = ($rayon === $c['name']);
                            $cntCat = isset($genreCountsMap[$c['name']]) ? $genreCountsMap[$c['name']] : 0;
                            ?>
                            <li>
                                <a class="<?php echo $isCat ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('category' => $c['name'], 'genre' => '', 'page' => 1))); ?>">
                                    <span><?php echo !empty($c['icon']) ? e($c['icon']) . ' ' : ''; ?><?php echo e($c['name']); ?></span>
                                    <span class="ln-lib-count"><?php echo $cntCat; ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <h3>Filtres</h3>
                    <ul class="ln-lib-filter-list">
                        <li><a href="<?php echo e(bib_href(array(), array('category' => '', 'genre' => '', 'author' => '', 'rating_min' => '', 'year' => '', 'price' => '', 'search' => '', 'page' => 1))); ?>">Réinitialiser tout</a></li>
                        <?php if ($search !== ''): ?>
                            <li><a class="is-active" href="<?php echo e(bib_href($bibState, array('search' => '', 'page' => 1))); ?>">Effacer la recherche</a></li>
                        <?php endif; ?>
                    </ul>

                    <h3>Auteurs</h3>
                    <ul class="ln-lib-filter-list">
                        <li><a class="<?php echo $author === '' ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('author' => '', 'page' => 1))); ?>">Tous les auteurs</a></li>
                        <?php foreach ($authorsSidebar as $ar): ?>
                            <li>
                                <a class="<?php echo $author === $ar['author'] ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('author' => $ar['author'], 'page' => 1))); ?>">
                                    <span><?php echo e($ar['author']); ?></span>
                                    <span class="ln-lib-count"><?php echo (int)$ar['c']; ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <h3>Genres</h3>
                    <ul class="ln-lib-filter-list">
                        <li><a class="<?php echo $rayon === '' ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('category' => '', 'genre' => '', 'page' => 1))); ?>">Tous les genres</a></li>
                        <?php foreach ($genresSidebar as $g): ?>
                            <li>
                                <a class="<?php echo $rayon === $g['genre'] ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('category' => '', 'genre' => $g['genre'], 'page' => 1))); ?>">
                                    <span><?php echo e($g['genre']); ?></span>
                                    <span class="ln-lib-count"><?php echo (int)$g['c']; ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <h3>Notes</h3>
                    <ul class="ln-lib-filter-list">
                        <li><a class="<?php echo $rating_min === '' ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('rating_min' => '', 'page' => 1))); ?>">Toutes les notes</a></li>
                        <?php foreach (array('4' => '4★ et +', '3' => '3★ et +', '2' => '2★ et +') as $rv => $lab): ?>
                            <li>
                                <a class="<?php echo $rating_min === $rv ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('rating_min' => $rv, 'page' => 1))); ?>"><?php echo e($lab); ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <h3>Années</h3>
                    <ul class="ln-lib-filter-list">
                        <li><a class="<?php echo $year < 1 ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('year' => '', 'page' => 1))); ?>">Toutes les années</a></li>
                        <?php foreach ($yearsSidebar as $y): ?>
                            <?php if ((int)$y < 1) {
                                continue;
                            } ?>
                            <li>
                                <a class="<?php echo $year === (int)$y ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('year' => (string)(int)$y, 'page' => 1))); ?>"><?php echo (int)$y; ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <h3>Prix</h3>
                    <ul class="ln-lib-filter-list">
                        <li><a class="<?php echo $price_band === '' ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('price' => '', 'page' => 1))); ?>">Tous les prix</a></li>
                        <?php if ($hasPrice): ?>
                            <li><a class="<?php echo $price_band === 'free' ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('price' => 'free', 'page' => 1))); ?>">Gratuit / inclus</a></li>
                            <li><a class="<?php echo $price_band === 'lt10' ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('price' => 'lt10', 'page' => 1))); ?>">Moins de 10&nbsp;€</a></li>
                            <li><a class="<?php echo $price_band === '10to20' ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('price' => '10to20', 'page' => 1))); ?>">10&nbsp;€ – 20&nbsp;€</a></li>
                            <li><a class="<?php echo $price_band === 'gt20' ? 'is-active' : ''; ?>" href="<?php echo e(bib_href($bibState, array('price' => 'gt20', 'page' => 1))); ?>">20&nbsp;€ et +</a></li>
                        <?php else: ?>
                            <li><span style="display:block;padding:8px 10px;font-size:0.78rem;color:var(--lib-muted);">Ajoutez une colonne <code>price</code> à <code>books</code> pour activer les tranches de prix.</span></li>
                        <?php endif; ?>
                    </ul>
                </aside>

                <section class="ln-lib-maincol">
                    <div class="ln-lib-mobile-filters">
                        <button type="button" id="lnLibFilterToggle">Filtres &amp; rayons</button>
                    </div>

                    <header class="ln-lib-cat-hero">
                        <h1><?php echo e($catTitle); ?></h1>
                        <p><?php echo e($catDesc); ?></p>
                    </header>

                    <form class="ln-lib-toolbar-row" method="get" action="bibliotheque.php">
                        <input type="hidden" name="sort" value="<?php echo e($sort); ?>">
                        <?php foreach ($bibState as $k => $v): ?>
                            <?php if ($k !== 'search' && $k !== 'sort'): ?>
                                <input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <div class="ln-lib-search">
                            <span>🔍</span>
                            <input type="search" name="search" placeholder="Titre, auteur, mot-clé…" value="<?php echo e($search); ?>" autocomplete="off">
                        </div>
                        <button type="submit" class="ln-btn ln-btn-primary" style="padding:12px 22px;border-radius:999px;border:none;cursor:pointer;font-weight:800;background:var(--lib-pink);color:#fff;">Rechercher</button>
                        <span class="ln-lib-results-count"><?php echo (int)$total; ?> titre(s)</span>
                    </form>

                    <div class="ln-lib-toolbar-row" style="margin-top:-6px;">
                        <div class="ln-lib-sort">
                            <label for="libSort">Trier par</label>
                            <select id="libSort" name="sort">
                                <?php
                                $sortOpts = array(
                                    'new'        => 'Nouveautés',
                                    'rating'     => 'Mieux notés',
                                    'title'      => 'Titre A → Z',
                                    'title_desc' => 'Titre Z → A',
                                    'price_asc'  => 'Prix croissant',
                                    'price_desc' => 'Prix décroissant',
                                );
                                foreach ($sortOpts as $val => $lab):
                                ?>
                                    <option value="<?php echo e($val); ?>" <?php echo $sort === $val ? 'selected' : ''; ?>><?php echo e($lab); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <a class="ln-link" href="decouvrir.php" style="color:var(--lib-pink);">Voir la vitrine découverte →</a>
                    </div>

                    <?php if (empty($books)): ?>
                        <div class="ln-lib-empty">
                            <div style="font-size:2rem;margin-bottom:10px;">📭</div>
                            <p style="font-weight:800;color:var(--lib-navy);margin:0;">Aucun livre ne correspond à ces critères.</p>
                            <p style="margin-top:10px;">Élargissez les filtres ou <a href="<?php echo e(bib_href(array(), array('page' => 1))); ?>">réinitialisez la recherche</a>.</p>
                        </div>
                    <?php else: ?>
                        <div class="ln-lib-grid">
                            <?php foreach ($books as $b):
                                $cover = '';
                                if (!empty($b['cover_url'])) {
                                    $cover = $b['cover_url'];
                                } elseif (!empty($b['cover_image']) && @file_exists($b['cover_image'])) {
                                    $cover = $b['cover_image'];
                                }
                                $cc = isset($b['cover_color']) ? $b['cover_color'] : '#1e1b4b';
                                $priceDisp = '—';
                                if ($hasPrice && array_key_exists('price', $b) && $b['price'] !== null && $b['price'] !== '') {
                                    $pf = (float)$b['price'];
                                    if ($pf > 0) {
                                        $priceDisp = number_format($pf, 2, ',', ' ') . ' €';
                                    } else {
                                        $priceDisp = 'Inclus';
                                    }
                                }
                            ?>
                                <a class="ln-lib-card" href="book_details.php?id=<?php echo (int)$b['id']; ?>">
                                    <div class="ln-lib-card-cover">
                                        <?php if ($cover !== ''): ?>
                                            <img src="<?php echo e($cover); ?>" alt="<?php echo e($b['title']); ?>">
                                        <?php else: ?>
                                            <div class="ln-lib-card-fallback" style="background:linear-gradient(160deg,<?php echo e($cc); ?> 0%,#0f172a 100%);">
                                                <strong><?php echo e($b['title']); ?></strong>
                                                <em><?php echo e($b['author']); ?></em>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ln-lib-card-body">
                                        <div class="ln-lib-card-title"><?php echo e($b['title']); ?></div>
                                        <div class="ln-lib-card-author"><?php echo e($b['author']); ?></div>
                                        <div class="ln-lib-card-row">
                                            <span class="ln-lib-card-stars">★ <?php echo number_format((float)$b['rating'], 1); ?></span>
                                            <span class="ln-lib-card-price"><?php echo e($priceDisp); ?></span>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($totalPages > 1): ?>
                        <nav class="ln-lib-pagination" aria-label="Pagination">
                            <?php if ($page > 1): ?>
                                <a href="<?php echo e(bib_href($bibState, array('page' => $page - 1))); ?>">←</a>
                            <?php endif; ?>
                            <?php
                            $from = max(1, $page - 2);
                            $to   = min($totalPages, $page + 2);
                            for ($p = $from; $p <= $to; $p++):
                            ?>
                                <?php if ($p === $page): ?>
                                    <span class="is-current"><?php echo $p; ?></span>
                                <?php else: ?>
                                    <a href="<?php echo e(bib_href($bibState, array('page' => $p))); ?>"><?php echo $p; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php if ($page < $totalPages): ?>
                                <a href="<?php echo e(bib_href($bibState, array('page' => $page + 1))); ?>">→</a>
                            <?php endif; ?>
                        </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            </div>
        </div>

    </div>
</div>

<?php include 'includes/librinova_footer.php'; ?>

<script>
(function () {
  var sel = document.getElementById('libSort');
  if (sel) {
    sel.addEventListener('change', function () {
      var u = new URL(window.location.href);
      u.searchParams.set('sort', sel.value);
      u.searchParams.set('page', '1');
      window.location.href = u.toString();
    });
  }
  var btn = document.getElementById('lnLibFilterToggle');
  var side = document.getElementById('lnLibSidebar');
  if (btn && side) {
    btn.addEventListener('click', function () {
      side.classList.toggle('is-open');
    });
  }
})();
</script>
</body>
</html>
