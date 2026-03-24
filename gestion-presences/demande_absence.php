<?php
$pageTitle = 'Déclarer une absence';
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
        redirectWithMessage(BASE_URL . '/demande_absence.php', 'error', 'Token de sécurité invalide.');
    }

    $dateDebut = $_POST['date_debut'] ?? '';
    $dateFin   = $_POST['date_fin'] ?? '';
    $codeType  = $_POST['code_type'] ?? '';
    $motif     = trim($_POST['motif'] ?? '');
    $errors    = [];

    if (empty($dateDebut) || empty($dateFin) || empty($codeType)) {
        $errors[] = 'Tous les champs obligatoires doivent être remplis.';
    }
    if ($dateDebut && $dateFin && $dateDebut > $dateFin) {
        $errors[] = 'La date de début doit être antérieure à la date de fin.';
    }

    // Upload justificatif (obligatoire selon RG4)
    $justificatif = null;
    if (empty($_FILES['justificatif']['name'])) {
        $errors[] = 'Un justificatif est obligatoire pour toute déclaration d\'absence.';
    } else {
        $justificatif = uploadJustificatif($_FILES['justificatif']);
        if ($justificatif === null) {
            $errors[] = 'Fichier invalide. Formats acceptés : PDF, JPG, PNG, GIF. Taille max : 5 MB.';
        }
    }

    if (empty($errors)) {
        $stmt = $db->prepare("
            INSERT INTO absence (date_debut, date_fin, motif, justificatif, matricule, code_type)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$dateDebut, $dateFin, $motif, $justificatif, $mat, $codeType]);
        redirectWithMessage(BASE_URL . '/demande_absence.php', 'success', 'Votre absence a été déclarée avec succès. Elle est en attente de validation.');
    }
}

$typesAbsence = getAllTypesAbsence();
$csrf = generateCsrfToken();

// Historique absences
$stmtH = $db->prepare("
    SELECT ab.*, ta.libelle_type
    FROM absence ab
    JOIN type_absence ta ON ab.code_type = ta.code_type
    WHERE ab.matricule = ?
    ORDER BY ab.date_declaration DESC LIMIT 10
");
$stmtH->execute([$mat]);
$historique = $stmtH->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="grid-2" style="align-items:start;">
    <!-- Formulaire -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Déclarer une absence imprévue</span>
        </div>
        <div class="card-body">
            <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="margin:0 0 16px;">
                <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
                <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
            </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data" id="absenceForm">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div class="form-group">
                    <label class="form-label" for="code_type">Type d'absence *</label>
                    <select name="code_type" id="code_type" class="form-control" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($typesAbsence as $ta): ?>
                        <option value="<?= e($ta['code_type']) ?>"
                            <?= ($_POST['code_type'] ?? '') === $ta['code_type'] ? 'selected' : '' ?>>
                            <?= e($ta['libelle_type']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="date_debut">Date de début *</label>
                        <input type="date" name="date_debut" id="date_debut" class="form-control"
                            value="<?= e($_POST['date_debut'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="date_fin">Date de fin *</label>
                        <input type="date" name="date_fin" id="date_fin" class="form-control"
                            value="<?= e($_POST['date_fin'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="motif">Motif</label>
                    <textarea name="motif" id="motif" class="form-control" rows="3"
                        placeholder="Décrivez brièvement le motif de votre absence"><?= e($_POST['motif'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Justificatif *</label>
                    <div class="file-upload-area" id="dropZone" onclick="document.getElementById('justificatif').click()">
                        <input type="file" name="justificatif" id="justificatif" accept=".pdf,.jpg,.jpeg,.png,.gif">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                        <p id="fileLabel">Cliquez ou glissez un fichier ici</p>
                        <p style="font-size:0.75rem;color:var(--text-muted);margin-top:4px;">PDF, JPG, PNG — max 5 MB</p>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                    Déclarer l'absence
                </button>
            </form>
        </div>
    </div>

    <!-- Historique -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Mes absences déclarées</span>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($historique)): ?>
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
                        <tr><th>Type</th><th>Période</th><th>Justificatif</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historique as $h): ?>
                        <tr>
                            <td><?= e($h['libelle_type']) ?></td>
                            <td><?= formatDate($h['date_debut']) ?> – <?= formatDate($h['date_fin']) ?></td>
                            <td>
                                <?php if ($h['justificatif']): ?>
                                <a href="<?= UPLOAD_URL . e($h['justificatif']) ?>" target="_blank" class="btn btn-sm btn-outline">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                                        <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                                    </svg>
                                    Voir
                                </a>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= badgeStatut($h['statut_validation']) ?></td>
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
// Afficher le nom du fichier sélectionné
document.getElementById('justificatif').addEventListener('change', function() {
    const label = document.getElementById('fileLabel');
    if (this.files.length > 0) {
        label.textContent = '✓ ' + this.files[0].name;
        label.style.color = 'var(--success)';
        label.style.fontWeight = '600';
        document.getElementById('dropZone').style.borderColor = 'var(--success)';
        document.getElementById('dropZone').style.background = 'var(--success-light)';
    }
});

// Drag & drop
const dropZone = document.getElementById('dropZone');
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    const input = document.getElementById('justificatif');
    input.files = e.dataTransfer.files;
    input.dispatchEvent(new Event('change'));
});

// Sync date_fin min
document.getElementById('date_debut').addEventListener('change', function() {
    document.getElementById('date_fin').min = this.value;
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
