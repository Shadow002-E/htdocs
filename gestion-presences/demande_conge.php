<?php
$pageTitle = 'Demande de congé';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/fonctions.php';

requireLogin();
$agent = getCurrentAgent();
$db    = getDB();
$mat   = $agent['matricule'];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        redirectWithMessage(BASE_URL . '/demande_conge.php', 'error', 'Token de sécurité invalide.');
    }

    $dateDebut  = $_POST['date_debut'] ?? '';
    $dateFin    = $_POST['date_fin'] ?? '';
    $codeType   = $_POST['code_type_c'] ?? '';
    $motif      = trim($_POST['motif'] ?? '');

    $errors = [];

    if (empty($dateDebut) || empty($dateFin) || empty($codeType)) {
        $errors[] = 'Tous les champs obligatoires doivent être remplis.';
    }

    if ($dateDebut && $dateFin && $dateDebut > $dateFin) {
        $errors[] = 'La date de début doit être antérieure à la date de fin.';
    }

    if ($dateDebut && $dateDebut < date('Y-m-d')) {
        $errors[] = 'La date de début ne peut pas être dans le passé.';
    }

    if (empty($errors)) {
        $joursOuvrables = calculerJoursOuvrables($dateDebut, $dateFin);
        $solde = getSoldeConges($mat);

        // Validation solde
        if ($joursOuvrables > $solde) {
            $errors[] = "Solde insuffisant. Vous demandez $joursOuvrables jour(s) mais votre solde est de $solde jour(s).";
        }

        // Validation durée max par type (Si définie)
        $stmtType = $db->prepare("SELECT duree_max_jours, libelle FROM type_conge WHERE code_type_c = ?");
        $stmtType->execute([$codeType]);
        $typeData = $stmtType->fetch();
        if ($typeData && !empty($typeData['duree_max_jours']) && $joursOuvrables > $typeData['duree_max_jours']) {
            $errors[] = "La durée maximale pour un " . e($typeData['libelle']) . " est de " . $typeData['duree_max_jours'] . " jours. Votre demande est de $joursOuvrables jours.";
        }
    }

    if (empty($errors)) {
        $stmt = $db->prepare("
            INSERT INTO demande_conge (date_debut, date_fin, motif, matricule, code_type_c)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$dateDebut, $dateFin, $motif, $mat, $codeType]);
        redirectWithMessage(BASE_URL . '/demande_conge.php', 'success', 'Votre demande de congé a été soumise avec succès.');
    }
}

$typesConge = getAllTypesConge();
$solde = getSoldeConges($mat);
$csrf  = generateCsrfToken();

// Historique des demandes
$stmtH = $db->prepare("
    SELECT dc.*, tc.libelle AS type_libelle
    FROM demande_conge dc
    JOIN type_conge tc ON dc.code_type_c = tc.code_type_c
    WHERE dc.matricule = ?
    ORDER BY dc.date_demande DESC
    LIMIT 10
");
$stmtH->execute([$mat]);
$historique = $stmtH->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="grid-2" style="align-items:start;">
    <!-- Formulaire -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Nouvelle demande de congé</span>
            <div class="stat-card" style="padding:8px 16px;margin:0;border:none;box-shadow:none;background:var(--primary-pale);">
                <div style="text-align:center;">
                    <div style="font-size:1.4rem;font-weight:800;color:var(--primary);"><?= $solde ?></div>
                    <div style="font-size:0.7rem;color:var(--text-secondary);">jours disponibles</div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="margin:0 0 16px;">
                <div>
                    <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
                <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="congeForm" data-validate>
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div class="form-group">
                    <label class="form-label" for="code_type_c">Type de congé *</label>
                    <select name="code_type_c" id="code_type_c" class="form-control" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($typesConge as $tc): ?>
                        <option value="<?= e($tc['code_type_c']) ?>"
                            <?= ($_POST['code_type_c'] ?? '') === $tc['code_type_c'] ? 'selected' : '' ?>>
                            <?= e($tc['libelle']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="date_debut">Date de début *</label>
                        <input type="date" name="date_debut" id="date_debut" class="form-control"
                            min="<?= date('Y-m-d') ?>"
                            value="<?= e($_POST['date_debut'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="date_fin">Date de fin *</label>
                        <input type="date" name="date_fin" id="date_fin" class="form-control"
                            min="<?= date('Y-m-d') ?>"
                            value="<?= e($_POST['date_fin'] ?? '') ?>" required>
                    </div>
                </div>

                <!-- Calcul automatique -->
                <div id="joursCalc" style="display:none;padding:12px;background:var(--primary-pale);border-radius:var(--radius-sm);margin-bottom:16px;font-size:0.875rem;">
                    <strong style="color:var(--primary);" id="joursCount">0</strong> jour(s) ouvrable(s) demandé(s)
                    <span id="soldeWarning" style="color:var(--danger);display:none;"> — ⚠️ Solde insuffisant !</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="motif">Motif</label>
                    <textarea name="motif" id="motif" class="form-control" rows="3"
                        placeholder="Précisez le motif de votre demande (optionnel)"><?= e($_POST['motif'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                    Soumettre la demande
                </button>
            </form>
        </div>
    </div>

    <!-- Historique -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Mes demandes</span>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($historique)): ?>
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
                            <th>Début</th>
                            <th>Fin</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historique as $h): ?>
                        <tr>
                            <td><?= e($h['type_libelle']) ?></td>
                            <td><?= formatDate($h['date_debut']) ?></td>
                            <td><?= formatDate($h['date_fin']) ?></td>
                            <td>
                                <?= badgeStatut($h['statut']) ?>
                                <?php if ($h['commentaire_validateur']): ?>
                                <span title="<?= e($h['commentaire_validateur']) ?>" style="cursor:help;color:var(--text-muted);font-size:0.75rem;"> ℹ</span>
                                <?php endif; ?>
                            </td>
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
const solde = <?= $solde ?>;

function calculerJoursOuvrables(debut, fin) {
    let count = 0;
    let current = new Date(debut);
    const end = new Date(fin);
    while (current <= end) {
        const day = current.getDay();
        if (day !== 0 && day !== 6) count++;
        current.setDate(current.getDate() + 1);
    }
    return count;
}

function updateCalc() {
    const debut = document.getElementById('date_debut').value;
    const fin   = document.getElementById('date_fin').value;
    const calcDiv = document.getElementById('joursCalc');
    const countEl = document.getElementById('joursCount');
    const warnEl  = document.getElementById('soldeWarning');
    const submitBtn = document.getElementById('submitBtn');

    if (debut && fin && debut <= fin) {
        const jours = calculerJoursOuvrables(debut, fin);
        countEl.textContent = jours;
        calcDiv.style.display = 'block';

        if (jours > solde) {
            warnEl.style.display = 'inline';
            submitBtn.disabled = true;
            calcDiv.style.background = 'var(--danger-light)';
            countEl.style.color = 'var(--danger)';
        } else {
            warnEl.style.display = 'none';
            submitBtn.disabled = false;
            calcDiv.style.background = 'var(--primary-pale)';
            countEl.style.color = 'var(--primary)';
        }
    } else {
        calcDiv.style.display = 'none';
    }
}

document.getElementById('date_debut').addEventListener('change', updateCalc);
document.getElementById('date_fin').addEventListener('change', updateCalc);

// Synchroniser date_fin min avec date_debut
document.getElementById('date_debut').addEventListener('change', function() {
    document.getElementById('date_fin').min = this.value;
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
