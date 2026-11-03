<?php
// API de déconnexion admin - inclus par index.php

$_SESSION = [];
session_destroy();
setcookie('login_admin', '', time() - 3600, '/');

echo json_encode(['success' => true]);
