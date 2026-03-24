<?php
$pageTitle = 'Tableau de bord';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/fonctions.php';

requireLogin();

// Rediriger l'admin vers son espace
if (!empty($_SESSION['is_admin'])) {
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit;
}

$agent = getCurrentAgent();
$db    = getDB();
$mat   = $agent['matricule'];

// --- Données pour l'agent ---
$solde = getSoldeConges($mat);

// Derniers pointages (5)
$stmtP = $db->prepare("SELECT * FROM pointage WHERE matricule = ? ORDER BY date_heure DESC LIMIT 5");
$stmtP->execute([$mat]);
$dernierPointages = $stmtP->fetchAll();

// Dernier pointage aujourd'hui
$dernierAujourdhui = getDernierPointageAujourdhui($mat);
$prochainType      = getProchainTypePointage($mat);

// Demandes de congé récentes (3)
$stmtC = $db->prepare("
    SELECT dc.*, tc.libelle AS type_libelle
    FROM demande_conge dc
    JOIN type_conge tc ON dc.code_type_c = tc.code_type_c
    WHERE dc.matricule = ?
    ORDER BY dc.date_demande DESC LIMIT 3
");
$stmtC->execute([$mat]);
$demandesConge = $stmtC->fetchAll();

// Absences récentes (3)
$stmtA = $db->prepare("
    SELECT ab.*, ta.libelle_type
    FROM absence ab
    JOIN type_absence ta ON ab.code_type = ta.code_type
    WHERE ab.matricule = ?
    ORDER BY ab.date_declaration DESC LIMIT 3
");
$stmtA->execute([$mat]);
$absences = $stmtA->fetchAll();

// --- Données supplémentaires pour le responsable ---
$pendingConges   = 0;
$pendingAbsences = 0;
$agentsService   = [];

if ($agent['est_responsable']) {
    $stmtPC = $db->prepare("
        SELECT COUNT(*) FROM demande_conge dc
        JOIN agent a ON dc.matricule = a.matricule
        WHERE dc.statut = 'en_attente' AND a.code_service = ?
    ");
    $stmtPC->execute([$agent['code_service']]);
    $pendingConges = (int)$stmtPC->fetchColumn();

    $stmtPA = $db->prepare("
        SELECT COUNT(*) FROM absence ab
        JOIN agent a ON ab.matricule = a.matricule
        WHERE ab.statut_validation = 'en_attente' AND a.code_service = ?
    ");
    $stmtPA->execute([$agent['code_service']]);
    $pendingAbsences = (int)$stmtPA->fetchColumn();

    $stmtAS = $db->prepare("
        SELECT matricule, nom, prenom, actif FROM agent
        WHERE code_service = ? AND matricule != ? ORDER BY nom
    ");
    $stmtAS->execute([$agent['code_service'], $mat]);
    $agentsService = $stmtAS->fetchAll();
}

// --- Données pour les graphiques personnels ---
// 1. Tendance personnelle (6 derniers mois)
$statsPointages = $db->prepare("
    SELECT DATE_FORMAT(date_heure, '%Y-%m') as mois, COUNT(*) as total
    FROM pointage
    WHERE matricule = ? AND date_heure >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY mois
    ORDER BY mois ASC
");
$statsPointages->execute([$mat]);
$statsP = $statsPointages->fetchAll();

// 2. Répartition personnelle des congés (Validés)
$statsConges = $db->prepare("
    SELECT tc.libelle, COUNT(dc.id_demande) as total
    FROM demande_conge dc
    JOIN type_conge tc ON dc.code_type_c = tc.code_type_c
    WHERE dc.matricule = ? AND dc.statut = 'validee'
    GROUP BY tc.libelle
");
$statsConges->execute([$mat]);
$statsC = $statsConges->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Welcome message -->
<div class="mb-3">
    <h1 style="font-size:1.4rem;font-weight:800;color:var(--text-primary);margin-bottom:4px;">
        Bonjour, <?= e($agent['prenom']) ?> ! 👋
    </h1>
    <p style="color:var(--text-secondary);font-size:0.9rem;">
        Voici un aperçu de votre situation aujourd'hui.
    </p>
</div>

<!-- Stats cards -->
<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
        </div>
        <div class="stat-info-text">
            <div class="stat-value"><?= $solde ?></div>
            <div class="stat-label">Jours de congé restants</div>
        </div>
    </div>

    <?php if ($agent['est_responsable']): ?>
    <div class="stat-card stat-warning">
        <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="9 11 12 14 22 4"/>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
            </svg>
        </div>
        <div class="stat-info-text">
            <div class="stat-value"><?= $pendingConges + $pendingAbsences ?></div>
            <div class="stat-label">Demandes en attente</div>
        </div>
    </div>

    <div class="stat-card stat-info">
        <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
        </div>
        <div class="stat-info-text">
            <div class="stat-value"><?= count($agentsService) ?></div>
            <div class="stat-label">Agents dans mon service</div>
        </div>
    </div>
    <?php else: ?>
    <div class="stat-card stat-success">
        <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
            </svg>
        </div>
        <div class="stat-info-text">
            <div class="stat-value"><?= $dernierAujourdhui ? formatDate($dernierAujourdhui['date_heure'], 'H:i') : '--:--' ?></div>
            <div class="stat-label">Dernier pointage aujourd'hui</div>
        </div>
    </div>
    <?php endif; ?>

    <div class="stat-card stat-info">
        <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
            </svg>
        </div>
        <div class="stat-info-text">
            <div class="stat-value"><?= count($absences) ?></div>
            <div class="stat-label">Absences déclarées</div>
        </div>
    </div>
</div>

<!-- Action rapide pointage -->
<div class="card mb-3">
    <div class="card-header">
        <span class="card-title">Pointage rapide</span>
        <span class="text-muted" style="font-size:0.8rem;"><?= (new DateTime())->format('l d F Y') ?></span>
    </div>
    <div class="card-body text-center" style="padding: 32px;">
        <p style="color:var(--text-secondary);margin-bottom:20px;">
            Prochain pointage : <strong><?= $prochainType === 'E' ? 'Entrée' : 'Sortie' ?></strong>
        </p>
        <a href="<?= BASE_URL ?>/pointage.php" class="btn btn-primary btn-lg">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
            </svg>
            Aller au pointage
        </a>
    </div>
</div>

<!-- Graphiques personnels -->
<div class="grid-2 mt-3 mb-3">
    <div class="card">
        <div class="card-header">
            <span class="card-title">Ma Tendance de présence</span>
        </div>
        <div class="card-body">
            <canvas id="chartPersoPointages" style="max-height: 200px;"></canvas>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <span class="card-title">Mes Congés par type</span>
        </div>
        <div class="card-body">
            <canvas id="chartPersoConges" style="max-height: 200px;"></canvas>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Dernières demandes de congé -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Mes demandes de congé</span>
            <a href="<?= BASE_URL ?>/demande_conge.php" class="btn btn-sm btn-outline">+ Nouvelle</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($demandesConge)): ?>
            <div class="empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
                <p>Aucune demande de congé</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Période</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($demandesConge as $dc): ?>
                        <tr>
                            <td><?= e($dc['type_libelle']) ?></td>
                            <td><?= formatDate($dc['date_debut']) ?> – <?= formatDate($dc['date_fin']) ?></td>
                            <td><?= badgeStatut($dc['statut']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Responsable : demandes en attente -->
    <?php if ($agent['est_responsable']): ?>
    <div class="card">
        <div class="card-header">
            <span class="card-title">Demandes à valider</span>
            <a href="<?= BASE_URL ?>/validation.php" class="btn btn-sm btn-primary">Voir tout</a>
        </div>
        <div class="card-body">
            <?php if ($pendingConges + $pendingAbsences === 0): ?>
            <div class="empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <polyline points="9 11 12 14 22 4"/>
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                </svg>
                <p>Aucune demande en attente</p>
            </div>
            <?php else: ?>
            <div style="display:flex;gap:16px;justify-content:center;margin-bottom:16px;">
                <div style="text-align:center;padding:16px 24px;background:var(--primary-pale);border-radius:var(--radius-md);">
                    <div style="font-size:2rem;font-weight:800;color:var(--primary);"><?= $pendingConges ?></div>
                    <div style="font-size:0.78rem;color:var(--text-secondary);">Congés</div>
                </div>
                <div style="text-align:center;padding:16px 24px;background:var(--warning-light);border-radius:var(--radius-md);">
                    <div style="font-size:2rem;font-weight:800;color:var(--warning);"><?= $pendingAbsences ?></div>
                    <div style="font-size:0.78rem;color:var(--text-secondary);">Absences</div>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/validation.php" class="btn btn-primary btn-block">
                Traiter les demandes
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php else: ?>
    <!-- Agent : absences récentes -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Mes absences</span>
            <a href="<?= BASE_URL ?>/demande_absence.php" class="btn btn-sm btn-outline">+ Déclarer</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($absences)): ?>
            <div class="empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                </svg>
                <p>Aucune absence déclarée</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Type</th><th>Période</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($absences as $ab): ?>
                        <tr>
                            <td><?= e($ab['libelle_type']) ?></td>
                            <td><?= formatDate($ab['date_debut']) ?> – <?= formatDate($ab['date_fin']) ?></td>
                            <td><?= badgeStatut($ab['statut_validation']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const getChartColors = () => {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        return {
            text: isDark ? '#f1f5f9' : '#64748b',
            grid: isDark ? 'rgba(255, 255, 255, 0.15)' : 'rgba(0, 0, 0, 0.05)'
        };
    };

    const applyThemeToChart = (chart) => {
        const colors = getChartColors();
        if (chart.config.options.scales) {
            Object.values(chart.config.options.scales).forEach(scale => {
                if (scale.ticks) scale.ticks.color = colors.text;
                if (scale.grid) scale.grid.color = colors.grid;
            });
        }
        if (chart.config.options.plugins && chart.config.options.plugins.legend) {
            chart.config.options.plugins.legend.labels.color = colors.text;
        }
        chart.update();
    };

    const colors = getChartColors();
    Chart.defaults.color = colors.text;
    Chart.defaults.borderColor = colors.grid;

    // 1. Tendance (Line)
    const ctxP = document.getElementById('chartPersoPointages').getContext('2d');
    const chartP = new Chart(ctxP, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($statsP, 'mois')) ?>,
            datasets: [{
                label: 'Présences',
                data: <?= json_encode(array_column($statsP, 'total')) ?>,
                borderColor: '#1565C0',
                backgroundColor: 'rgba(21, 101, 192, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { 
                y: { beginAtZero: true, ticks: { precision: 0, color: colors.text }, grid: { color: colors.grid } },
                x: { ticks: { color: colors.text }, grid: { color: colors.grid } }
            }
        }
    });

    // 2. Congés (Doughnut)
    const ctxC = document.getElementById('chartPersoConges').getContext('2d');
    const chartC = new Chart(ctxC, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($statsC, 'libelle')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($statsC, 'total')) ?>,
                backgroundColor: ['#1565C0', '#42A5F5', '#90CAF9', '#BBDEFB']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { 
                    position: 'right',
                    labels: { color: colors.text }
                }
            }
        }
    });

    window.addEventListener('themeChanged', () => {
        applyThemeToChart(chartP);
        applyThemeToChart(chartC);
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
