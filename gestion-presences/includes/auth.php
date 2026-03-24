<?php
/**
 * IPNETP - Gestion de l'authentification et des sessions
 */

require_once __DIR__ . '/config.php';

/**
 * Vérifie que l'utilisateur est connecté, sinon redirige vers login
 */
function requireLogin(): void {
    if (empty($_SESSION['matricule'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Vérifie que l'utilisateur est administrateur
 */
function requireAdmin(): void {
    requireLogin();
    if (empty($_SESSION['is_admin'])) {
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
}

/**
 * Vérifie que l'utilisateur est responsable de service
 */
function requireResponsable(): void {
    requireLogin();
    if (empty($_SESSION['est_responsable']) && empty($_SESSION['is_admin'])) {
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
}

/**
 * Connecte un utilisateur et crée la session
 */
function loginUser(string $email, string $password): array {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT a.*, s.libelle AS libelle_service
        FROM agent a
        JOIN service s ON a.code_service = s.code_service
        WHERE a.email = ? AND a.actif = TRUE
    ");
    $stmt->execute([$email]);
    $agent = $stmt->fetch();

    if (!$agent || !password_verify($password, $agent['mot_de_passe_hache'])) {
        return ['success' => false, 'message' => 'Email ou mot de passe incorrect.'];
    }

    // Régénérer l'ID de session pour prévenir la fixation de session
    session_regenerate_id(true);

    $_SESSION['matricule']       = $agent['matricule'];
    $_SESSION['nom']             = $agent['nom'];
    $_SESSION['prenom']          = $agent['prenom'];
    $_SESSION['email']           = $agent['email'];
    $_SESSION['code_service']    = $agent['code_service'];
    $_SESSION['libelle_service'] = $agent['libelle_service'];
    $_SESSION['est_responsable'] = (bool)$agent['est_responsable'];
    $_SESSION['is_admin']        = (bool)$agent['is_admin'];
    $_SESSION['solde_conges']    = $agent['solde_conges'];

    // Déterminer le rôle pour l'affichage
    if ($agent['is_admin']) {
        $_SESSION['role'] = 'admin';
    } elseif ($agent['est_responsable']) {
        $_SESSION['role'] = 'responsable';
    } else {
        $_SESSION['role'] = 'agent';
    }

    return ['success' => true];
}

/**
 * Déconnecte l'utilisateur
 */
function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Retourne les infos de l'agent connecté
 */
function getCurrentAgent(): array {
    return [
        'matricule'       => $_SESSION['matricule'] ?? '',
        'nom'             => $_SESSION['nom'] ?? '',
        'prenom'          => $_SESSION['prenom'] ?? '',
        'email'           => $_SESSION['email'] ?? '',
        'code_service'    => $_SESSION['code_service'] ?? '',
        'libelle_service' => $_SESSION['libelle_service'] ?? '',
        'est_responsable' => $_SESSION['est_responsable'] ?? false,
        'is_admin'        => $_SESSION['is_admin'] ?? false,
        'role'            => $_SESSION['role'] ?? 'agent',
        'solde_conges'    => $_SESSION['solde_conges'] ?? 0,
    ];
}

/**
 * Vérifie si l'utilisateur est connecté (sans redirection)
 */
function isLoggedIn(): bool {
    return !empty($_SESSION['matricule']);
}
