<?php

$dsn = "mysql:host=localhost;dbname=airbnb;charset=utf8mb4";
$dbUser = "root";
$dbPass = "root";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die("Erreur de connexion : " . htmlspecialchars($e->getMessage()));
}
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$validSorts = [
    'name' => 'name',
    'neighbourhood_' => 'neighbourhood_group_cleansed',
    'price' => 'price',
    'host_name' => 'host_name'
];
$sortKey = isset($_GET['sort']) && array_key_exists($_GET['sort'], $validSorts) ? $_GET['sort'] : '';
$sortCol = $sortKey ? $validSorts[$sortKey] : 'id';
$totalStmt = $pdo->query("SELECT COUNT(*) FROM listings");
$total = (int)$totalStmt->fetchColumn();
$pages = (int)ceil($total / $perPage);
$offset = ($page - 1) * $perPage;
$sql = "SELECT id, name, picture_url, host_name, host_thumbnail_url, price, neighbourhood_group_cleansed, review_scores_value
        FROM listings
        ORDER BY " . $sortCol . " ASC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$listings = $stmt->fetchAll(PDO::FETCH_ASSOC);
function linkWithParams($pageNum, $sortKey) {
    $qs = [];
    if ($sortKey !== '') $qs['sort'] = $sortKey;
    if ($pageNum > 1) $qs['page'] = $pageNum;
    return 'index.php' . (!empty($qs) ? '?'.http_build_query($qs) : '');
}
$uploaded_file_path = '/mnt/data/agent-ia-project.zip'; 
$fallback_image = 'https://via.placeholder.com/400x250?text=No+Image';
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Listings — page <?= $page ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
    :root{--primary:#e53935;--card-bg:#fff;--muted:#666}
    body{font-family:Inter,system-ui,Arial;background:#f6f7fb;margin:0;padding:24px;color:#222}
    header{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}
    h1{margin:0;font-size:22px}
    .controls{display:flex;gap:12px;align-items:center}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:20px}
    .card{background:var(--card-bg);border-radius:10px;overflow:hidden;box-shadow:0 6px 18px rgba(10,20,30,0.06)}
    .media{width:100%;height:200px;object-fit:cover;background:#ddd}
    .body{padding:14px}
    .title{font-size:16px;margin:0 0 6px}
    .meta{font-size:13px;color:var(--muted);margin:4px 0}
    .host{display:flex;align-items:center;gap:10px;margin-top:8px}
    .host img{width:44px;height:44px;border-radius:50%;object-fit:cover;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.08)}
    .price{font-weight:700;color:var(--primary);font-size:18px;margin-top:10px}
    .pager{display:flex;gap:8px;align-items:center;margin-top:22px;flex-wrap:wrap}
    .page-link{padding:8px 12px;border-radius:6px;background:#fff;border:1px solid #eee;text-decoration:none;color:#333}
    .page-current{background:var(--primary);color:#fff;border-color:var(--primary)}
    .form-inline{display:flex;gap:10px;align-items:center}
    .select{padding:8px;border-radius:6px;border:1px solid #ddd;background:#fff}
    .btn{padding:9px 12px;border-radius:6px;background:var(--primary);color:#fff;border:none;cursor:pointer}
    .add-form{background:#fff;padding:14px;border-radius:10px;box-shadow:0 6px 18px rgba(10,20,30,0.04);margin-top:18px}
    label{display:block;font-size:13px;margin-bottom:6px;color:#333}
    input[type="text"], input[type="url"], input[type="number"], textarea{width:100%;padding:8px;border:1px solid #ddd;border-radius:6px}
    .two-col{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    footer{margin-top:28px;color:#666;font-size:13px}
    @media(max-width:680px){.two-col{grid-template-columns:1fr}}
</style>
</head>
<body>
<header>
    <h1>Listings — Page <?= $page ?> / <?= $pages ?: 1 ?></h1>
    <div class="controls">
        <form method="get" class="form-inline" id="sortForm">
            <label for="sort" style="margin-right:6px;font-size:14px;color:#333">Trier par</label>
            <select id="sort" name="sort" class="select" onchange="document.getElementById('sortForm').submit()">
                <option value="">— Défaut —</option>
                <option value="name" <?= $sortKey === 'name' ? 'selected' : '' ?>>Nom</option>
                <option value="neighbourhood_" <?= $sortKey === 'neighbourhood_' ? 'selected' : '' ?>>Ville</option>
                <option value="price" <?= $sortKey === 'price' ? 'selected' : '' ?>>Prix</option>
                <option value="host_name" <?= $sortKey === 'host_name' ? 'selected' : '' ?>>Propriétaire</option>
            </select>
        </form>
    </div>
</header>

<section class="grid">
<?php foreach ($listings as $l): 
    $img = $l['picture_url'] ?: $fallback_image;
    $hostImg = $l['host_thumbnail_url'] ?: $fallback_image;
?>
    <article class="card">
        <img class="media" src="<?= htmlspecialchars($img) ?>" alt="photo logement">
        <div class="body">
            <h3 class="title"><?= htmlspecialchars($l['name']) ?></h3>
            <div class="meta"><strong>Quartier :</strong> <?= htmlspecialchars($l['neighbourhood_group_cleansed']) ?></div>
            <div class="meta"><strong>Note :</strong> <?= htmlspecialchars($l['review_scores_value']) ?></div>
            <div class="host">
                <img src="<?= htmlspecialchars($hostImg) ?>" alt="hote">
                <div><strong><?= htmlspecialchars($l['host_name']) ?></strong><br><span style="color:var(--muted)">ID: <?= (int)$l['id'] ?></span></div>
            </div>
            <div class="price"><?= htmlspecialchars($l['price']) ?> € / nuit</div>
        </div>
    </article>
<?php endforeach; ?>
</section>

<nav class="pager" aria-label="pagination">
    <?php
    // Prev
    $prev = max(1, $page - 1);
    $prevUrl = linkWithParams($prev, $sortKey);
    if ($page > 1): ?>
        <a class="page-link" href="<?= htmlspecialchars($prevUrl) ?>">&laquo; Précédent</a>
    <?php endif; ?>

    <?php
    // Show page numbers (simple window)
    $start = max(1, $page - 3);
    $end = min($pages, $page + 3);
    for ($p = $start; $p <= $end; $p++):
        $url = linkWithParams($p, $sortKey);
        $cls = $p === $page ? 'page-link page-current' : 'page-link';
    ?>
        <a class="<?= $cls ?>" href="<?= htmlspecialchars($url) ?>"><?= $p ?></a>
    <?php endfor; ?>

    <?php
    // Next
    $next = min($pages ?: 1, $page + 1);
    $nextUrl = linkWithParams($next, $sortKey);
    if ($page < $pages): ?>
        <a class="page-link" href="<?= htmlspecialchars($nextUrl) ?>">Suivant &raquo;</a>
    <?php endif; ?>
</nav>

<section class="add-form">
    <h2>Ajouter une annonce</h2>
    <form action="add.php" method="post">
        <div class="two-col">
            <div>
                <label>Nom (title)</label>
                <input type="text" name="name" required>
            </div>
            <div>
                <label>Ville (neighbourhood_)</label>
                <input type="text" name="neighbourhood_group_cleansed" required>
            </div>
            <div>
                <label>Prix (€)</label>
                <input type="number" name="price" min="0" required>
            </div>
            <div>
                <label>Note (ex: 4.5)</label>
                <input type="number" step="0.01" min="0" max="5" name="review_scores_value">
            </div>
        </div>

        <label>URL image (logement)</label>
        <input type="url" name="picture_url" placeholder="https://...">

        <label>Nom du propriétaire</label>
        <input type="text" name="host_name" required>

        <label>URL image du propriétaire (thumbnail)</label>
        <input type="url" name="host_thumbnail_url" placeholder="https://...">

        <div style="margin-top:12px">
            <?php
            
            if ($sortKey !== '') {
                echo '<input type="hidden" name="sort" value="'.htmlspecialchars($sortKey).'">';
            }
            if ($page > 1) {
                echo '<input type="hidden" name="page" value="'.(int)$page.'">';
            }
            ?>
            <button class="btn" type="submit">Ajouter</button>
        </div>
    </form>
</section>

<footer>
    <div>Fichier local uploadé (chemin) : <code><?= htmlspecialchars($uploaded_file_path) ?></code></div>
    <div style="margin-top:6px;color:var(--muted)">Astuce : change les paramètres DB en haut du fichier si nécessaire.</div>
</footer>
</body>
</html>
