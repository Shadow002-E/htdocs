<?php
/**
 * IPNETP - Configuration de la base de données
 * Fichier de configuration principal
 */

// ============================================================
// PARAMÈTRES DE CONNEXION
// ============================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'ipnetp');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ============================================================
// PARAMÈTRES DE L'APPLICATION
// ============================================================
define('APP_NAME', 'IPNETP - Gestion des Présences');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/gestion-presences');
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'application/pdf']);

// ============================================================
// TIMEZONE
// ============================================================
date_default_timezone_set('Africa/Abidjan');

// ============================================================
// CONNEXION PDO
// ============================================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Erreur de connexion à la base de données.']));
        }
    }
    return $pdo;
}

// Démarrer la session si pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false, // Mettre true en production avec HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}
