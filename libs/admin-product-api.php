<?php
// API de gestion des produits admin - inclus par index.php

if (!isset($_SESSION['login_admin']) || empty($_SESSION['login_admin'])) {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé.']);
    exit;
}

try {
    $pdo = new PDO('mysql:host=' . MysqlConfig::SERVEUR . ';dbname=' . MysqlConfig::BASE, MysqlConfig::UTILISATEUR, MysqlConfig::MOT_DE_PASSE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET CHARACTER SET utf8");
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur base de données: ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $stmt = $pdo->query('SELECT id, name, type, material, material_label, type_label, description, prix, uw, dimensions, couleurs FROM produits ORDER BY id DESC');
    $produits = $stmt->fetchAll();
    echo json_encode(['success' => true, 'produits' => $produits]);
    exit;
}

if ($action === 'delete') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID produit invalide.']);
        exit;
    }
    $stmt = $pdo->prepare('DELETE FROM produits WHERE id = :id');
    $stmt->execute(['id' => $id]);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $material = trim($_POST['material'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $prix = trim($_POST['prix'] ?? '');
    $uw = trim($_POST['uw'] ?? '');

    if ($name === '' || $type === '' || $material === '' || $description === '') {
        echo json_encode(['success' => false, 'message' => 'Merci de remplir les champs obligatoires.']);
        exit;
    }

    $materialLabel = ucfirst($material);
    $typeLabel = ucfirst($type);
    $dimensions = trim($_POST['dimensions'] ?? '');
    $couleurs = trim($_POST['couleurs'] ?? '');
    $image = trim($_POST['image'] ?? '');

    $stmt = $pdo->prepare(
        'INSERT INTO produits (name, type, material, material_label, type_label, description, prix, uw, dimensions, couleurs, image)
         VALUES (:name, :type, :material, :material_label, :type_label, :description, :prix, :uw, :dimensions, :couleurs, :image)'
    );
    $stmt->execute([
        'name' => $name,
        'type' => $type,
        'material' => $material,
        'material_label' => $materialLabel,
        'type_label' => $typeLabel,
        'description' => $description,
        'prix' => $prix,
        'uw' => $uw,
        'dimensions' => $dimensions,
        'couleurs' => $couleurs,
        'image' => $image
    ]);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    if ($id <= 0 || empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Données invalides.']);
        exit;
    }
    $stmt = $pdo->prepare('UPDATE produits SET name=?,type=?,material=?,material_label=?,type_label=?,description=?,prix=?,uw=?,dimensions=?,couleurs=?,image=? WHERE id=?');
    $stmt->execute([
        $name,
        trim($_POST['type'] ?? ''),
        trim($_POST['material'] ?? ''),
        ucfirst(trim($_POST['material'] ?? '')),
        ucfirst(trim($_POST['type'] ?? '')),
        trim($_POST['description'] ?? ''),
        trim($_POST['prix'] ?? ''),
        trim($_POST['uw'] ?? ''),
        trim($_POST['dimensions'] ?? ''),
        trim($_POST['couleurs'] ?? ''),
        trim($_POST['image'] ?? ''),
        $id
    ]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Action inconnue.']);
