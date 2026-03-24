<?php
$pageTitle = 'Pointage';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/fonctions.php';

requireLogin();
$agent = getCurrentAgent();
$db    = getDB();
$mat   = $agent['matricule'];

// Traitement du pointage
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pointer') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        redirectWithMessage(BASE_URL . '/pointage.php', 'error', 'Token de sécurité invalide.');
    }

    $prochainType = getProchainTypePointage($mat);
    if ($prochainType === 'DONE') {
        redirectWithMessage(BASE_URL . '/pointage.php', 'error', 'Vous avez déjà effectué vos pointages pour aujourd\'hui.');
    }

    $contrainte = verifierContrainteHoraire($prochainType);
    if (!$contrainte['autorise']) {
        redirectWithMessage(BASE_URL . '/pointage.php', 'error', $contrainte['message']);
    }

    $motif = $_POST['motif_retard'] ?? null;
    if (!empty($contrainte['besoin_motif']) && empty($motif)) {
        redirectWithMessage(BASE_URL . '/pointage.php', 'error', 'Un motif de retard est obligatoire après 08h00.');
    }

    $stmt = $db->prepare("INSERT INTO pointage (type, matricule, motif_retard) VALUES (?, ?, ?)");
    $stmt->execute([$prochainType, $mat, $motif]);

    // Mettre à jour journee_travail
    $today = date('Y-m-d');
    if ($prochainType === 'E') {
        $stmtJ = $db->prepare("
            INSERT INTO journee_travail (date, heure_arrivee, statut, matricule)
            VALUES (?, CURTIME(), 'P', ?)
            ON DUPLICATE KEY UPDATE heure_arrivee = IF(heure_arrivee IS NULL, CURTIME(), heure_arrivee), statut = 'P'
        ");
        $stmtJ->execute([$today, $mat]);
    } else {
        $stmtJ = $db->prepare("
            INSERT INTO journee_travail (date, heure_depart, statut, matricule)
            VALUES (?, CURTIME(), 'P', ?)
            ON DUPLICATE KEY UPDATE heure_depart = CURTIME()
        ");
        $stmtJ->execute([$today, $mat]);
    }

    $typeLabel = $prochainType === 'E' ? 'Entrée' : 'Sortie';
    redirectWithMessage(BASE_URL . '/pointage.php', 'success', "Pointage ($typeLabel) enregistré avec succès.");
}

// Données affichage
$prochainType = getProchainTypePointage($mat);
$csrf = generateCsrfToken();

// Pointages du jour
$stmtAuj = $db->prepare("
    SELECT * FROM pointage WHERE matricule = ? AND DATE(date_heure) = CURDATE()
    ORDER BY date_heure ASC
");
$stmtAuj->execute([$mat]);
$pointagesAujourdhui = $stmtAuj->fetchAll();

// Pointages des 7 derniers jours
$stmtHist = $db->prepare("
    SELECT DATE(date_heure) AS jour,
           MIN(CASE WHEN type='E' THEN TIME(date_heure) END) AS premiere_entree,
           MAX(CASE WHEN type='S' THEN TIME(date_heure) END) AS derniere_sortie,
           COUNT(*) AS nb_pointages
    FROM pointage
    WHERE matricule = ? AND date_heure >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(date_heure)
    ORDER BY jour DESC
");
$stmtHist->execute([$mat]);
$historiqueJours = $stmtHist->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="grid-2" style="align-items:start;">
    <!-- Bouton de pointage -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Pointer maintenant</span>
            <span class="text-muted" style="font-size:0.8rem;" id="currentTime"></span>
        </div>
        <div class="card-body">
            <div class="pointage-container">
                <form method="POST" action="" id="pointageForm">
                    <input type="hidden" name="action" value="pointer">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                    <?php 
                    $contrainte = verifierContrainteHoraire($prochainType); 
                    ?>

                    <?php if ($prochainType === 'DONE'): ?>
                        <div class="alert alert-success" style="text-align:center;">
                            Vous avez terminé vos pointages pour aujourd'hui.
                        </div>
                    <?php else: ?>
                        <?php if (!$contrainte['autorise']): ?>
                            <div class="alert alert-warning" style="margin-bottom:20px;">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:8px;vertical-align:middle;">
                                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                <?= $contrainte['message'] ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($contrainte['besoin_motif']): ?>
                            <div class="form-group" style="margin-bottom:20px;">
                                <label for="motif_retard" style="font-weight:600;display:block;margin-bottom:8px;color:var(--text-secondary);">
                                    Motif de retard (Requis)
                                </label>
                                <textarea name="motif_retard" id="motif_retard" class="form-control" placeholder="Expliquez brièvement votre retard..." required style="min-height:80px;"></textarea>
                            </div>
                        <?php endif; ?>

                        <button type="submit"
                            class="pointage-btn <?= $prochainType === 'E' ? 'btn-entree' : 'btn-sortie' ?>"
                            id="pointageBtn"
                            <?= !$contrainte['autorise'] ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
                            <div class="pointage-pulse"></div>
                            <?php if ($prochainType === 'E'): ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                                    <polyline points="10 17 15 12 10 7"/>
                                    <line x1="15" y1="12" x2="3" y2="12"/>
                                </svg>
                                <span>ENTRÉE</span>
                            <?php else: ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                    <polyline points="16 17 21 12 16 7"/>
                                    <line x1="21" y1="12" x2="9" y2="12"/>
                                </svg>
                                <span>SORTIE</span>
                            <?php endif; ?>
                        </button>

                        <p style="margin-top:24px;color:var(--text-secondary);font-size:0.875rem;text-align:center;">
                            Cliquez pour enregistrer votre
                            <strong><?= $prochainType === 'E' ? 'arrivée' : 'départ' ?></strong>
                        </p>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Pointages du jour -->
            <div style="border-top:1px solid var(--border);padding-top:16px;margin-top:8px;">
                <h4 style="font-size:0.85rem;font-weight:700;color:var(--text-secondary);margin-bottom:12px;text-transform:uppercase;letter-spacing:0.5px;">
                    Aujourd'hui
                </h4>
                <?php if (empty($pointagesAujourdhui)): ?>
                <p style="color:var(--text-muted);font-size:0.85rem;text-align:center;padding:12px;">
                    Aucun pointage aujourd'hui
                </p>
                <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <?php foreach ($pointagesAujourdhui as $p): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 12px;background:var(--bg);border-radius:var(--radius-sm);">
                        <span><?= badgePointage($p['type']) ?></span>
                        <span style="font-weight:600;font-size:0.9rem;"><?= formatDate($p['date_heure'], 'H:i') ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Historique des 7 derniers jours -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">7 derniers jours</span>
            <a href="<?= BASE_URL ?>/historique.php" class="btn btn-sm btn-outline">Tout voir</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($historiqueJours)): ?>
            <div class="empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                </svg>
                <p>Aucun pointage récent</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Arrivée</th>
                            <th>Départ</th>
                            <th>Pointages</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historiqueJours as $j): ?>
                        <tr>
                            <td><?= formatDate($j['jour']) ?></td>
                            <td><?= $j['premiere_entree'] ? substr($j['premiere_entree'], 0, 5) : '<span class="text-muted">-</span>' ?></td>
                            <td><?= $j['derniere_sortie'] ? substr($j['derniere_sortie'], 0, 5) : '<span class="text-muted">-</span>' ?></td>
                            <td><span class="badge badge-primary"><?= $j['nb_pointages'] ?></span></td>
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
// Horloge en temps réel
function updateClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    const el = document.getElementById('currentTime');
    if (el) el.textContent = h + ':' + m + ':' + s;
}
setInterval(updateClock, 1000);
updateClock();

// Confirmation avant pointage
document.getElementById('pointageForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('pointageBtn');
    btn.style.transform = 'scale(0.95)';
    setTimeout(() => btn.style.transform = '', 200);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
