<?php
// API réalisations admin - inclus par index.php

if (!isset($_SESSION['login_admin']) || empty($_SESSION['login_admin'])) {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé.']);
    exit;
}

try {
    $pdo = new PDO('mysql:host=' . MysqlConfig::SERVEUR . ';dbname=' . MysqlConfig::BASE . ';charset=utf8mb4',
        MysqlConfig::UTILISATEUR, MysqlConfig::MOT_DE_PASSE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur BD: ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $stmt = $pdo->query('SELECT * FROM realisations ORDER BY annee DESC, id DESC');
    echo json_encode(['success' => true, 'realisations' => $stmt->fetchAll()]);
    exit;
}

if ($action === 'add') {
    $titre = trim($_POST['titre'] ?? '');
    if (empty($titre)) {
        echo json_encode(['success' => false, 'message' => 'Le titre est requis.']);
        exit;
    }
    $stmt = $pdo->prepare('INSERT INTO realisations (titre, lieu, annee, materiau, description, image) VALUES (?,?,?,?,?,?)');
    $stmt->execute([
        $titre,
        trim($_POST['lieu'] ?? ''),
        trim($_POST['annee'] ?? ''),
        trim($_POST['materiau'] ?? ''),
        trim($_POST['description'] ?? ''),
        trim($_POST['image'] ?? '')
    ]);
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    exit;
}

if ($action === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $titre = trim($_POST['titre'] ?? '');
    if ($id <= 0 || empty($titre)) {
        echo json_encode(['success' => false, 'message' => 'Données invalides.']);
        exit;
    }
    $stmt = $pdo->prepare('UPDATE realisations SET titre=?,lieu=?,annee=?,materiau=?,description=?,image=? WHERE id=?');
    $stmt->execute([
        $titre,
        trim($_POST['lieu'] ?? ''),
        trim($_POST['annee'] ?? ''),
        trim($_POST['materiau'] ?? ''),
        trim($_POST['description'] ?? ''),
        trim($_POST['image'] ?? ''),
        $id
    ]);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'delete') {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) { echo json_encode(['success' => false, 'message' => 'ID invalide.']); exit; }
    $pdo->prepare('DELETE FROM realisations WHERE id=?')->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Action inconnue.']);
