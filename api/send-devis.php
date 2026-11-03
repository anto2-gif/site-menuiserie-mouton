<?php
/**
 * Script de traitement du formulaire de devis
 * Envoie les emails via Mail class
 */

session_start();
header('Content-Type: application/json');

require_once '../configs/chemins.class.php';
require_once Chemins::CONFIGS . 'mysql_config.class.php';
require_once Chemins::MODELES . 'gestion_boutique.class.php';
require_once Chemins::LIBS . 'mail.php';

$response = ['success' => false, 'message' => 'Erreur'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode($response);
    exit;
}

// Récupérer et valider les données
$data = [
    'prenom' => trim($_POST['prenom'] ?? ''),
    'nom' => trim($_POST['nom'] ?? ''),
    'email' => trim($_POST['email'] ?? ''),
    'phone' => trim($_POST['phone'] ?? ''),
    'projet' => trim($_POST['projet'] ?? ''),
    'materiau' => trim($_POST['materiau'] ?? ''),
    'description' => trim($_POST['description'] ?? ''),
];

// Valider les champs requis
if (empty($data['prenom']) || empty($data['nom']) || empty($data['email']) || empty($data['projet']) || empty($data['description'])) {
    echo json_encode(['success' => false, 'message' => 'Veuillez remplir tous les champs obligatoires']);
    exit;
}

if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Email invalide']);
    exit;
}

// Traiter les photos uploadées
$uploadedFiles = [];
if (!empty($_FILES['photoInput']['name'][0])) {
    $uploadDir = '../public/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    foreach ($_FILES['photoInput']['name'] as $key => $name) {
        if ($_FILES['photoInput']['error'][$key] !== UPLOAD_ERR_OK) continue;
        $tmpName = $_FILES['photoInput']['tmp_name'][$key];
        $size = $_FILES['photoInput']['size'][$key];
        $type = $_FILES['photoInput']['type'][$key];
        // Valider taille (< 10MB) et type
        if ($size > 10 * 1024 * 1024) continue;
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (!in_array($type, $allowedTypes)) continue;
        $newName = uniqid() . '_' . basename($name);
        $path = $uploadDir . $newName;
        if (move_uploaded_file($tmpName, $path)) {
            $uploadedFiles[] = $path;
        }
    }
}
$data['photos'] = $uploadedFiles;

// Récupérer le panier
$panier = [];
if (!empty($_POST['panier'])) {
    $panier = json_decode($_POST['panier'], true) ?: [];
}

$data['panier'] = $panier;
// Enregistrer la demande en base de données si possible
$panierJson = json_encode($panier, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
GestionBoutique::ajouterDevis(
    $data['prenom'],
    $data['nom'],
    $data['email'],
    $data['phone'],
    $data['projet'],
    $data['materiau'],
    $data['description'],
    $panierJson
);
// Envoyer les emails
$result = Mail::envoyerDevis($data);

echo json_encode($result);
?>
