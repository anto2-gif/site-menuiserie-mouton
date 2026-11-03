<?php
// API de connexion admin - inclus par index.php

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['identifiant']) || !isset($data['password'])) {
    echo json_encode(['success' => false, 'message' => 'Données de connexion manquantes.']);
    exit;
}

$login = trim($data['identifiant']);
$password = trim($data['password']);

if (GestionBoutique::isAdminOK($login, $password)) {
    $_SESSION['login_admin'] = $login;
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Identifiant ou mot de passe incorrect.']);
