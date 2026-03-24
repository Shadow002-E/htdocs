<?php
$pageTitle = 'Tableau de bord Admin';
require_once __DIR__ . '/includes/auth_admin.php';
$db = getDB();

// Statistiques globales
$stats = [];
$stats['agents_actifs']   = (int)$db->query("SELECT COUNT(*) FROM agent WHERE actif = TRUE AND is_admin = FALSE")->fetchColumn();
$stats['services']        = (int)$db->query("SELECT COUNT(*) FROM service")->fetchColumn();
$stats['conges_attente']  = (int)$db->query("SELECT COUNT(*) FROM demande_conge WHERE statut = 'en_attente'")->fetchColumn();
$stats['absences_attente']= (int)$db->query("SELECT COUNT(*) FROM absence WHERE statut_validation = 'en_attente'")->fetchColumn();
$stats['pointages_auj']   = (int)$db->query("SELECT COUNT(*) FROM pointage WHERE DATE(date_heure) = CURDATE()")->fetchColumn();
$stats['agents_inactifs'] = (int)$db->query("SELECT COUNT(*) FROM agent WHERE actif = FALSE")->fetchColumn();

// Dernières demandes de congé
$derniersConges = $db->query("
    SELECT dc.*, a.nom, a.prenom, s.libelle AS service, tc.libelle AS type_libelle
    FROM demande_conge dc
    JOIN agent a ON dc.matricule = a.matricule
    JOIN service s ON a.code_service = s.code_service
    JOIN type_conge tc ON dc.code_type_c = tc.code_type_c
    ORDER BY dc.date_demande DESC LIMIT 5
")->fetchAll();

// Agents récemment ajoutés
$derniersAgents = $db->query("
    SELECT a.*, s.libelle AS libelle_service
    FROM agent a JOIN service s ON a.code_service = s.code_service
    WHERE a.is_admin = FALSE
    ORDER BY a.date_embauche DESC LIMIT 5
")->fetchAll();

// --- Données pour les graphiques ---
// 1. Tendance des pointages (6 derniers mois)
$statsPointages = $db->query("
    SELECT DATE_FORMAT(date_heure, '%Y-%m') as mois, COUNT(*) as total
    FROM pointage
    WHERE date_heure >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY mois
    ORDER BY mois ASC
")->fetchAll();

// 2. Répartition des congés (Validés)
$statsConges = $db->query("
    SELECT tc.libelle, COUNT(dc.id_demande) as total
    FROM demande_conge dc
    JOIN type_conge tc ON dc.code_type_c = tc.code_type_c
    WHERE dc.statut = 'validee'
    GROUP BY tc.libelle
")->fetchAll();

// 3. Statistiques par service
$statsServices = $db->query("
    SELECT s.libelle, COUNT(a.matricule) as nb_agents
    FROM service s
    LEFT JOIN agent a ON s.code_service = a.code_service AND a.is_admin = FALSE
    GROUP BY s.code_service
    ORDER BY nb_agents DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Welcome message -->
<div class="mb-3">
    <h1 style="font-size:1.4rem;font-weight:800;color:var(--text-primary);margin-bottom:4px;">
        Bonjour, Administrateur ! 👋
    </h1>
    <p style="color:var(--text-secondary);font-size:0.9rem;">
        Voici l'état global du système aujourd'hui.
    </p>
</div>

<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
        </div>
        <div class="stat-info-text">
            <div class="stat-value"><?= $stats['agents_actifs'] ?></div>
            <div class="stat-label">Agents actifs</div>
        </div>
    </div>

    <div class="stat-card stat-info">
        <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
        </div>
        <div class="stat-info-text">
            <div class="stat-value"><?= $stats['services'] ?></div>
            <div class="stat-label">Services</div>
        </div>
    </div>

    <div class="stat-card stat-warning">
        <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
        </div>
        <div class="stat-info-text">
            <div class="stat-value"><?= $stats['conges_attente'] + $stats['absences_attente'] ?></div>
            <div class="stat-label">Demandes en attente</div>
        </div>
    </div>

    <div class="stat-card stat-success">
        <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
            </svg>
        </div>
        <div class="stat-info-text">
            <div class="stat-value"><?= $stats['pointages_auj'] ?></div>
            <div class="stat-label">Pointages aujourd'hui</div>
        </div>
    </div>
</div>
</div>

<div class="grid-2 mt-3 mb-3">
    <!-- Graphique : Tendance des pointages -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Tendance des pointages (6 mois)</span>
        </div>
        <div class="card-body">
            <canvas id="chartPointages" style="max-height: 250px;"></canvas>
        </div>
    </div>

    <!-- Graphique : Répartition des congés -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Répartition des congés (Validés)</span>
        </div>
        <div class="card-body">
            <canvas id="chartConges" style="max-height: 250px;"></canvas>
        </div>
    </div>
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

    // 1. Tendance des pointages (Line Chart)
    const ctxP = document.getElementById('chartPointages').getContext('2d');
    const chartP = new Chart(ctxP, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($statsPointages, 'mois')) ?>,
            datasets: [{
                label: 'Nombre de pointages',
                data: <?= json_encode(array_column($statsPointages, 'total')) ?>,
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

    // 2. Répartition des congés (Doughnut Chart)
    const ctxC = document.getElementById('chartConges').getContext('2d');
    const chartC = new Chart(ctxC, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($statsConges, 'libelle')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($statsConges, 'total')) ?>,
                backgroundColor: ['#1565C0', '#42A5F5', '#90CAF9', '#BBDEFB', '#E3F2FD']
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

    // Écouter les changements de thème
    window.addEventListener('themeChanged', (e) => {
        applyThemeToChart(chartP);
        applyThemeToChart(chartC);
    });
});
</script>

</div>

<!-- Statistiques par service -->
<div class="card mt-3 mb-3">
    <div class="card-header">
        <span class="card-title">Effectifs par service</span>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Service</th><th>Nombre d'agents</th><th>Part (%)</th></tr></thead>
                <tbody>
                    <?php 
                    $totalAgents = array_sum(array_column($statsServices, 'nb_agents')) ?: 1;
                    foreach ($statsServices as $ss): 
                        $percent = round(($ss['nb_agents'] / $totalAgents) * 100);
                    ?>
                    <tr>
                        <td><?= e($ss['libelle']) ?></td>
                        <td><span class="badge badge-primary"><?= $ss['nb_agents'] ?></span></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div style="flex:1;height:6px;background:var(--bg);border-radius:3px;overflow:hidden;">
                                    <div style="width:<?= $percent ?>%;height:100%;background:var(--primary);"></div>
                                </div>
                                <span style="font-size:0.75rem;font-weight:600;min-width:30px;"><?= $percent ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Dernières demandes de congé -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Dernières demandes de congé</span>
            <a href="<?= BASE_URL ?>/admin/agents.php" class="btn btn-sm btn-outline">Gérer les agents</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($derniersConges)): ?>
            <div class="empty-state"><p>Aucune demande</p></div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Agent</th><th>Service</th><th>Type</th><th>Statut</th></tr></thead>
                    <tbody>
                        <?php foreach ($derniersConges as $dc): ?>
                        <tr>
                            <td><?= e($dc['prenom'].' '.$dc['nom']) ?></td>
                            <td><?= e($dc['service']) ?></td>
                            <td><?= e($dc['type_libelle']) ?></td>
                            <td><?= badgeStatut($dc['statut']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Agents récents -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Agents récents</span>
            <a href="<?= BASE_URL ?>/admin/agents.php" class="btn btn-sm btn-primary">+ Ajouter</a>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Nom</th><th>Service</th><th>Statut</th></tr></thead>
                    <tbody>
                        <?php foreach ($derniersAgents as $ag): ?>
                        <tr>
                            <td>
                                <div><?= e($ag['prenom'].' '.$ag['nom']) ?></div>
                                <div style="font-size:0.75rem;color:var(--text-muted);"><?= e($ag['matricule']) ?></div>
                            </td>
                            <td><?= e($ag['libelle_service']) ?></td>
                            <td>
                                <?php if ($ag['actif']): ?>
                                <span class="badge badge-success">Actif</span>
                                <?php else: ?>
                                <span class="badge badge-danger">Inactif</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Accès rapides -->
<div class="card mt-3">
    <div class="card-header"><span class="card-title">Accès rapides</span></div>
    <div class="card-body">
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="<?= BASE_URL ?>/admin/agents.php" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/>
                </svg>
                Ajouter un agent
            </a>
            <a href="<?= BASE_URL ?>/admin/services.php" class="btn btn-outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                </svg>
                Gérer les services
            </a>
            <a href="<?= BASE_URL ?>/admin/types_conge.php" class="btn btn-outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                </svg>
                Types de congé
            </a>
            <a href="<?= BASE_URL ?>/admin/types_absence.php" class="btn btn-outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                </svg>
                Types d'absence
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
