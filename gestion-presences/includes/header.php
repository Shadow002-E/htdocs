<?php
/**
 * IPNETP - En-tête commun des pages
 * @var string $pageTitle Titre de la page
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/fonctions.php';

requireLogin();
$agent = getCurrentAgent();
$flash = getFlashMessage();

// Déterminer la page active
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'IPNETP') ?> – <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <a href="<?= BASE_URL ?>/dashboard.php" style="display: flex; align-items: center; gap: 12px; text-decoration: none;">
                <img src="<?= BASE_URL ?>/assets/img/login-ipnetp.png" alt="IPNETP" style="height: 35px; width: auto; display: block;">
                <div class="brand-text">
                    <span class="brand-sub" style="margin-left: 0; font-size: 0.85rem;">Présences</span>
                </div>
            </a>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar">
                <?= strtoupper(substr($agent['prenom'], 0, 1) . substr($agent['nom'], 0, 1)) ?>
            </div>
            <div class="user-info">
                <span class="user-name"><?= e($agent['prenom'] . ' ' . $agent['nom']) ?></span>
                <span class="user-role">
                    <?php if ($agent['is_admin']): ?>
                        <span class="role-badge role-admin">Admin</span>
                    <?php elseif ($agent['est_responsable']): ?>
                        <span class="role-badge role-resp">Responsable</span>
                    <?php else: ?>
                        <span class="role-badge role-agent">Agent</span>
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">
                <span class="nav-label">Principal</span>
                <a href="<?= BASE_URL ?>/dashboard.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>
                    <span>Tableau de bord</span>
                </a>
                <a href="<?= BASE_URL ?>/pointage.php" class="nav-item <?= $currentPage === 'pointage' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                    </svg>
                    <span>Pointage</span>
                </a>
            </div>

            <div class="nav-section">
                <span class="nav-label">Demandes</span>
                <a href="<?= BASE_URL ?>/demande_conge.php" class="nav-item <?= $currentPage === 'demande_conge' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <span>Demande de congé</span>
                </a>
                <a href="<?= BASE_URL ?>/demande_absence.php" class="nav-item <?= $currentPage === 'demande_absence' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/>
                        <line x1="9" y1="15" x2="15" y2="15"/>
                    </svg>
                    <span>Déclarer une absence</span>
                </a>
                <a href="<?= BASE_URL ?>/historique.php" class="nav-item <?= $currentPage === 'historique' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                    <span>Historique</span>
                </a>
            </div>

            <?php if ($agent['est_responsable'] || $agent['is_admin']): ?>
            <div class="nav-section">
                <span class="nav-label">Gestion</span>
                <a href="<?= BASE_URL ?>/validation.php" class="nav-item <?= $currentPage === 'validation' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="9 11 12 14 22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                    <span>Validations</span>
                    <?php
                    $db = getDB();
                    $stmtCount = $db->prepare("
                        SELECT COUNT(*) FROM (
                            SELECT id_demande FROM demande_conge dc
                            JOIN agent a ON dc.matricule = a.matricule
                            WHERE dc.statut = 'en_attente' AND a.code_service = ?
                            UNION ALL
                            SELECT id_absence FROM absence ab
                            JOIN agent a ON ab.matricule = a.matricule
                            WHERE ab.statut_validation = 'en_attente' AND a.code_service = ?
                        ) t
                    ");
                    $stmtCount->execute([$agent['code_service'], $agent['code_service']]);
                    $pendingCount = (int)$stmtCount->fetchColumn();
                    if ($pendingCount > 0): ?>
                        <span class="nav-badge"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </a>
            </div>
            <?php endif; ?>

            <?php if ($agent['is_admin']): ?>
            <div class="nav-section">
                <span class="nav-label">Administration</span>
                <a href="<?= BASE_URL ?>/admin/index.php" class="nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <span>Espace Admin</span>
                </a>
            </div>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="<?= BASE_URL ?>/profil.php" class="nav-item <?= $currentPage === 'profil' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                <span>Mon profil</span>
            </a>
            <a href="<?= BASE_URL ?>/logout.php" class="nav-item nav-logout">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                <span>Déconnexion</span>
            </a>
        </div>
    </aside>

    <!-- Overlay mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Main content -->
    <main class="main-content">
        <!-- Top bar -->
        <header class="topbar">
            <button class="topbar-toggle" id="sidebarToggle" aria-label="Menu">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
            <div class="topbar-title">
                <h1><?= e($pageTitle ?? 'Tableau de bord') ?></h1>
                <span class="topbar-service"><?= e($agent['libelle_service']) ?></span>
            </div>
            <div class="topbar-right">
                <button class="theme-toggle-btn" onclick="toggleTheme()" aria-label="Changer le thème" style="background:none;border:none;color:var(--text-secondary);margin-right:15px;display:flex;align-items:center;padding:8px;border-radius:50%;transition:background 0.2s;">
                    <!-- L'icône sera injectée par main.js -->
                </button>
                <span class="topbar-date"><?= (new DateTime())->format('d/m/Y') ?></span>
            </div>
        </header>

        <!-- Flash message -->
        <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" id="flashMessage">
            <span><?= e($flash['message']) ?></span>
            <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
        </div>
        <?php endif; ?>

        <div class="page-content">
