<?php
/**
 * IPNETP - En-tête admin
 * @var string $pageTitle
 */
require_once __DIR__ . '/auth_admin.php';
$agent = getCurrentAgent();
$flash = getFlashMessage();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin') ?> – Administration IPNETP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <a href="<?= BASE_URL ?>/admin/index.php" style="display: flex; align-items: center; gap: 12px; text-decoration: none;">
                <img src="<?= BASE_URL ?>/assets/img/login-ipnetp.png" alt="IPNETP" style="height: 35px; width: auto; display: block;">
                <div class="brand-text">
                    <span class="brand-sub" style="margin-left: 0; font-size: 0.85rem;">Administration</span>
                </div>
            </a>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar"><?= strtoupper(substr($agent['prenom'],0,1).substr($agent['nom'],0,1)) ?></div>
            <div class="user-info">
                <span class="user-name"><?= e($agent['prenom'].' '.$agent['nom']) ?></span>
                <span class="user-role"><span class="role-badge role-admin">Admin</span></span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">
                <span class="nav-label">Tableau de bord</span>
                <a href="<?= BASE_URL ?>/admin/index.php" class="nav-item <?= $currentPage==='index'?'active':'' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>
                    <span>Vue d'ensemble</span>
                </a>
            </div>
            <div class="nav-section">
                <span class="nav-label">Gestion</span>
                <a href="<?= BASE_URL ?>/admin/agents.php" class="nav-item <?= $currentPage==='agents'?'active':'' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    <span>Agents</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/services.php" class="nav-item <?= $currentPage==='services'?'active':'' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <span>Services</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/types_conge.php" class="nav-item <?= $currentPage==='types_conge'?'active':'' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <span>Types de congé</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/types_absence.php" class="nav-item <?= $currentPage==='types_absence'?'active':'' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                    </svg>
                    <span>Types d'absence</span>
                </a>
            </div>
            <div class="nav-section">
                <span class="nav-label">Documents</span>
                <a href="<?= BASE_URL ?>/admin/attestation_generator.php" class="nav-item <?= $currentPage==='attestation_generator'?'active':'' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
                    </svg>
                    <span>Attestations</span>
                </a>
            </div>
            <div class="nav-section">
                <span class="nav-label">Espace agent</span>
                <a href="<?= BASE_URL ?>/dashboard.php" class="nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="15 18 9 12 15 6"/>
                    </svg>
                    <span>Retour au portail</span>
                </a>
            </div>
        </nav>

        <div class="sidebar-footer">
            <a href="<?= BASE_URL ?>/logout.php" class="nav-item nav-logout">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                <span>Déconnexion</span>
            </a>
        </div>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="main-content">
        <header class="topbar">
            <button class="topbar-toggle" id="sidebarToggle" aria-label="Menu">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
            <div class="topbar-title">
                <h1><?= e($pageTitle ?? 'Administration') ?></h1>
                <span class="topbar-service">Espace Administrateur</span>
            </div>
            <div class="topbar-right">
                <button class="theme-toggle-btn" onclick="toggleTheme()" aria-label="Changer le thème" style="background:none;border:none;color:var(--text-secondary);margin-right:15px;display:flex;align-items:center;padding:8px;border-radius:50%;transition:background 0.2s;">
                    <!-- L'icône sera injectée par main.js -->
                </button>
                <span class="topbar-date"><?= (new DateTime())->format('d/m/Y') ?></span>
            </div>
        </header>

        <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" id="flashMessage">
            <span><?= e($flash['message']) ?></span>
            <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
        </div>
        <?php endif; ?>

        <div class="page-content">
