<?php
$pageTitle = 'Historique';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/fonctions.php';

requireLogin();
$agent = getCurrentAgent();
$db    = getDB();
$mat   = $agent['matricule'];

// Filtres
$activeTab = $_GET['tab'] ?? 'pointages';
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 15;
$offset    = ($page - 1) * $perPage;

// Pointages
$stmtP = $db->prepare("
    SELECT * FROM pointage WHERE matricule = ?
    ORDER BY date_heure DESC LIMIT $perPage OFFSET $offset
");
$stmtP->execute([$mat]);
$pointages = $stmtP->fetchAll();

$stmtPC = $db->prepare("SELECT COUNT(*) FROM pointage WHERE matricule = ?");
$stmtPC->execute([$mat]);
$totalPointages = (int)$stmtPC->fetchColumn();

// Congés
$stmtC = $db->prepare("
    SELECT dc.*, tc.libelle AS type_libelle
    FROM demande_conge dc
    JOIN type_conge tc ON dc.code_type_c = tc.code_type_c
    WHERE dc.matricule = ?
    ORDER BY dc.date_demande DESC LIMIT $perPage OFFSET $offset
");
$stmtC->execute([$mat]);
$conges = $stmtC->fetchAll();

$stmtCC = $db->prepare("SELECT COUNT(*) FROM demande_conge WHERE matricule = ?");
$stmtCC->execute([$mat]);
$totalConges = (int)$stmtCC->fetchColumn();

// Absences
$stmtA = $db->prepare("
    SELECT ab.*, ta.libelle_type
    FROM absence ab
    JOIN type_absence ta ON ab.code_type = ta.code_type
    WHERE ab.matricule = ?
    ORDER BY ab.date_declaration DESC LIMIT $perPage OFFSET $offset
");
$stmtA->execute([$mat]);
$absences = $stmtA->fetchAll();

$stmtAC = $db->prepare("SELECT COUNT(*) FROM absence WHERE matricule = ?");
$stmtAC->execute([$mat]);
$totalAbsences = (int)$stmtAC->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<div class="tabs">
    <button class="tab-btn <?= $activeTab === 'pointages' ? 'active' : '' ?>"
        onclick="switchTab('pointages', this)">
        Pointages <span class="badge badge-primary" style="margin-left:4px;"><?= $totalPointages ?></span>
    </button>
    <button class="tab-btn <?= $activeTab === 'conges' ? 'active' : '' ?>"
        onclick="switchTab('conges', this)">
        Congés <span class="badge badge-primary" style="margin-left:4px;"><?= $totalConges ?></span>
    </button>
    <button class="tab-btn <?= $activeTab === 'absences' ? 'active' : '' ?>"
        onclick="switchTab('absences', this)">
        Absences <span class="badge badge-primary" style="margin-left:4px;"><?= $totalAbsences ?></span>
    </button>
</div>

<!-- Boutons d'exportation -->
<div style="margin-bottom: 20px; display: flex; justify-content: flex-end; gap: 10px;">
    <div style="display:flex; align-items:center; gap:8px;">
        <span style="font-size:0.8rem; font-weight:600; color:var(--text-muted);">Mes Pointages :</span>
        <a href="<?= BASE_URL ?>/includes/export.php?type=pointages&format=csv" class="btn btn-sm btn-outline">CSV</a>
        <a href="<?= BASE_URL ?>/includes/export.php?type=pointages&format=pdf" class="btn btn-sm btn-outline" target="_blank">PDF</a>
    </div>
    <div style="width:1px; background:var(--border); margin:4px 0;"></div>
    <div style="display:flex; align-items:center; gap:8px;">
        <span style="font-size:0.8rem; font-weight:600; color:var(--text-muted);">Mes Congés :</span>
        <a href="<?= BASE_URL ?>/includes/export.php?type=conges&format=csv" class="btn btn-sm btn-outline">CSV</a>
        <a href="<?= BASE_URL ?>/includes/export.php?type=conges&format=pdf" class="btn btn-sm btn-outline" target="_blank">PDF</a>
    </div>
</div>

<!-- Pointages -->
<div class="tab-content <?= $activeTab === 'pointages' ? 'active' : '' ?>" id="tab-pointages">
    <div class="card">
        <div class="card-body" style="padding:0;">
            <?php if (empty($pointages)): ?>
            <div class="empty-state"><p>Aucun pointage enregistré</p></div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Date</th><th>Heure</th><th>Type</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pointages as $p): ?>
                        <tr>
                            <td><?= formatDate($p['date_heure']) ?></td>
                            <td><?= formatDate($p['date_heure'], 'H:i:s') ?></td>
                            <td><?= badgePointage($p['type']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalPointages > $perPage): ?>
            <div style="padding:16px;"><?= renderPagination($page, ceil($totalPointages/$perPage), '?tab=pointages&page=') ?></div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Congés -->
<div class="tab-content <?= $activeTab === 'conges' ? 'active' : '' ?>" id="tab-conges">
    <div class="card">
        <div class="card-body" style="padding:0;">
            <?php if (empty($conges)): ?>
            <div class="empty-state"><p>Aucune demande de congé</p></div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Type</th><th>Début</th><th>Fin</th><th>Durée</th><th>Demandé le</th><th>Statut</th><th>Commentaire</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($conges as $c): ?>
                        <tr>
                            <td><?= e($c['type_libelle']) ?></td>
                            <td><?= formatDate($c['date_debut']) ?></td>
                            <td><?= formatDate($c['date_fin']) ?></td>
                            <td><?= calculerJoursOuvrables($c['date_debut'], $c['date_fin']) ?> j.</td>
                            <td><?= formatDate($c['date_demande'], 'd/m/Y') ?></td>
                            <td><?= badgeStatut($c['statut']) ?></td>
                            <td style="font-size:0.8rem;color:var(--text-muted);"><?= e($c['commentaire_validateur'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Absences -->
<div class="tab-content <?= $activeTab === 'absences' ? 'active' : '' ?>" id="tab-absences">
    <div class="card">
        <div class="card-body" style="padding:0;">
            <?php if (empty($absences)): ?>
            <div class="empty-state"><p>Aucune absence déclarée</p></div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Type</th><th>Début</th><th>Fin</th><th>Déclaré le</th><th>Justificatif</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($absences as $a): ?>
                        <tr>
                            <td><?= e($a['libelle_type']) ?></td>
                            <td><?= formatDate($a['date_debut']) ?></td>
                            <td><?= formatDate($a['date_fin']) ?></td>
                            <td><?= formatDate($a['date_declaration'], 'd/m/Y') ?></td>
                            <td>
                                <?php if ($a['justificatif']): ?>
                                <a href="<?= UPLOAD_URL . e($a['justificatif']) ?>" target="_blank" class="btn btn-sm btn-outline">Voir</a>
                                <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                            </td>
                            <td><?= badgeStatut($a['statut_validation']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function switchTab(name, btn) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    btn.classList.add('active');
}
// Activer l'onglet depuis l'URL
const urlTab = new URLSearchParams(window.location.search).get('tab');
if (urlTab) {
    const btn = document.querySelector(`.tab-btn[onclick*="${urlTab}"]`);
    if (btn) switchTab(urlTab, btn);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
