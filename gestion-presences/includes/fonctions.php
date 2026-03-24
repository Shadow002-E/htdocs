<?php
/**
 * IPNETP - Fonctions utilitaires
 */

require_once __DIR__ . '/config.php';

/**
 * Récupère un agent par son matricule
 */
function getAgentByMatricule(string $matricule): ?array {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT a.*, s.libelle AS libelle_service
        FROM agent a
        JOIN service s ON a.code_service = s.code_service
        WHERE a.matricule = ?
    ");
    $stmt->execute([$matricule]);
    return $stmt->fetch() ?: null;
}

/**
 * Récupère le solde de congés d'un agent
 */
function getSoldeConges(string $matricule): int {
    $db = getDB();
    $stmt = $db->prepare("SELECT solde_conges FROM agent WHERE matricule = ?");
    $stmt->execute([$matricule]);
    return (int)($stmt->fetchColumn() ?? 0);
}

/**
 * Calcule le nombre de jours ouvrables entre deux dates (lun-ven)
 */
function calculerJoursOuvrables(string $dateDebut, string $dateFin): int {
    $debut = new DateTime($dateDebut);
    $fin   = new DateTime($dateFin);
    $fin->modify('+1 day');
    $jours = 0;
    $interval = new DateInterval('P1D');
    $periode = new DatePeriod($debut, $interval, $fin);
    foreach ($periode as $jour) {
        $dow = (int)$jour->format('N');
        if ($dow < 6) { // Lundi (1) à Vendredi (5)
            $jours++;
        }
    }
    return $jours;
}

/**
 * Formate une date en français
 */
function formatDate(string $date, string $format = 'd/m/Y'): string {
    if (empty($date)) return '-';
    return (new DateTime($date))->format($format);
}

/**
 * Formate un timestamp en français
 */
function formatDateTime(string $datetime): string {
    if (empty($datetime)) return '-';
    return (new DateTime($datetime))->format('d/m/Y H:i');
}

/**
 * Retourne le badge HTML pour un statut
 */
function badgeStatut(string $statut): string {
    $badges = [
        'en_attente' => '<span class="badge badge-warning">En attente</span>',
        'validee'    => '<span class="badge badge-success">Validée</span>',
        'refusee'    => '<span class="badge badge-danger">Refusée</span>',
    ];
    return $badges[$statut] ?? '<span class="badge badge-secondary">' . htmlspecialchars($statut) . '</span>';
}

/**
 * Retourne le badge HTML pour un type de pointage
 */
function badgePointage(string $type): string {
    if ($type === 'E') {
        return '<span class="badge badge-success">Entrée</span>';
    }
    return '<span class="badge badge-info">Sortie</span>';
}

/**
 * Gère l'upload sécurisé d'un justificatif
 * Retourne le nom du fichier ou null en cas d'erreur
 */
function uploadJustificatif(array $file): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return null;
    }

    // Vérification du type MIME réel
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, ALLOWED_TYPES, true)) {
        return null;
    }

    // Générer un nom unique
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('just_', true) . '.' . strtolower($ext);
    $destination = UPLOAD_DIR . $filename;

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $filename;
    }
    return null;
}

/**
 * Récupère tous les services
 */
function getAllServices(): array {
    $db = getDB();
    return $db->query("SELECT * FROM service ORDER BY libelle")->fetchAll();
}

/**
 * Récupère tous les types de congé
 */
function getAllTypesConge(): array {
    $db = getDB();
    return $db->query("SELECT * FROM type_conge ORDER BY libelle")->fetchAll();
}

/**
 * Récupère tous les types d'absence
 */
function getAllTypesAbsence(): array {
    $db = getDB();
    return $db->query("SELECT * FROM type_absence ORDER BY libelle_type")->fetchAll();
}

/**
 * Récupère le dernier pointage d'un agent aujourd'hui
 */
function getDernierPointageAujourdhui(string $matricule): ?array {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT * FROM pointage
        WHERE matricule = ? AND DATE(date_heure) = CURDATE()
        ORDER BY date_heure DESC
        LIMIT 1
    ");
    $stmt->execute([$matricule]);
    return $stmt->fetch() ?: null;
}

/**
 * Retourne le prochain type de pointage (E, S ou DONE)
 */
function getProchainTypePointage(string $matricule): string {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT 
            MIN(CASE WHEN type='E' THEN 1 ELSE 0 END) as a_entre,
            MIN(CASE WHEN type='S' THEN 1 ELSE 0 END) as a_sorti
        FROM pointage
        WHERE matricule = ? AND DATE(date_heure) = CURDATE()
    ");
    $stmt->execute([$matricule]);
    $p = $stmt->fetch();

    if (!$p || !$p['a_entre']) {
        return 'E';
    }
    if (!$p['a_sorti']) {
        return 'S';
    }
    return 'DONE';
}

/**
 * Vérifie si une action de pointage est autorisée à l'heure actuelle
 */
function verifierContrainteHoraire(string $type): array {
    $now = new DateTime();
    $heure = (int)$now->format('H');
    $minute = (int)$now->format('i');

    if ($type === 'E') {
        if ($heure >= 8) {
            return ['autorise' => true, 'besoin_motif' => true, 'message' => 'Retard détecté. Un motif est requis.'];
        }
        return ['autorise' => true, 'besoin_motif' => false];
    }

    if ($type === 'S') {
        // Sortie autorisée après 16:30
        if ($heure < 16 || ($heure === 16 && $minute < 30)) {
            return ['autorise' => false, 'message' => 'La sortie est autorisée uniquement à partir de 16:30.'];
        }
        return ['autorise' => true];
    }

    return ['autorise' => false, 'message' => 'Action non reconnue.'];
}

/**
 * Échappe une chaîne pour l'affichage HTML
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Génère un token CSRF
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifie le token CSRF
 */
function verifyCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Redirige avec un message flash
 */
function redirectWithMessage(string $url, string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    header('Location: ' . $url);
    exit;
}

/**
 * Récupère et efface le message flash
 */
function getFlashMessage(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Génère le HTML pour la pagination
 */
function renderPagination(int $currentPage, int $totalPages, string $baseUrl): string {
    if ($totalPages <= 1) return '';
    $html = '<div class="pagination">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $active = ($i === $currentPage) ? 'active' : '';
        $html .= '<a href="' . $baseUrl . $i . '" class="page-btn ' . $active . '">' . $i . '</a>';
    }
    $html .= '</div>';
    return $html;
}
