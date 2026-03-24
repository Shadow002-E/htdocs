<?php
/**
 * IPNETP - Vérification d'accès administrateur
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/fonctions.php';

requireLogin();

if (empty($_SESSION['is_admin'])) {
    http_response_code(403);
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}
