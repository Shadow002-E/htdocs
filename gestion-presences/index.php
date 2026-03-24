<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

// Si déjà connecté, rediriger selon le rôle
if (isLoggedIn()) {
    if (!empty($_SESSION['is_admin'])) {
        header('Location: ' . BASE_URL . '/admin/index.php');
    } else {
        header('Location: ' . BASE_URL . '/dashboard.php');
    }
    exit;
}

header('Location: ' . BASE_URL . '/login.php');
exit;
