<?php

$dsn = "mysql:host=localhost;dbname=airbnb;charset=utf8mb4";
$dbUser = "root";
$dbPass = "";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die("Erreur de connexion : " . htmlspecialchars($e->getMessage()));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
$name = trim($_POST['name'] ?? '');
$neigh = trim($_POST['neighbourhood_group_cleansed'] ?? '');
$price = isset($_POST['price']) ? (int)$_POST['price'] : null;
$score = isset($_POST['review_scores_value']) && $_POST['review_scores_value'] !== '' ? (float)$_POST['review_scores_value'] : null;
$picture = trim($_POST['picture_url'] ?? '');
$host = trim($_POST['host_name'] ?? '');
$host_thumb = trim($_POST['host_thumbnail_url'] ?? '');
$errors = [];
if ($name === '') $errors[] = "Le nom est requis.";
if ($neigh === '') $errors[] = "La ville est requise.";
if ($price === null || $price < 0) $errors[] = "Le prix est invalide.";
if ($host === '') $errors[] = "Le propriétaire est requis.";

if (!empty($errors)) {
    $msg = urlencode(implode(' | ', $errors));
    header("Location: index.php?msg={$msg}");
    exit;
}
$sql = "INSERT INTO listings (name, picture_url, host_name, host_thumbnail_url, price, neighbourhood_group_cleansed, review_scores_value)
        VALUES (:name, :picture, :host, :host_thumb, :price, :neigh, :score)";
$stm = $pdo->prepare($sql);
$stm->bindValue(':name', $name);
$stm->bindValue(':picture', $picture ?: null, PDO::PARAM_STR);
$stm->bindValue(':host', $host);
$stm->bindValue(':host_thumb', $host_thumb ?: null, PDO::PARAM_STR);
$stm->bindValue(':price', $price, PDO::PARAM_INT);
$stm->bindValue(':neigh', $neigh);
if ($score === null) {
    $stm->bindValue(':score', null, PDO::PARAM_NULL);
} else {
    $stm->bindValue(':score', $score);
}
$stm->execute();
$params = [];
if (!empty($_POST['sort'])) $params['sort'] = $_POST['sort'];
if (!empty($_POST['page'])) $params['page'] = (int)$_POST['page'];

header('Location: index.php' . (!empty($params) ? '?'.http_build_query($params) : ''));
exit;
