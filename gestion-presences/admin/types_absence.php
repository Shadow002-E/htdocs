<?php
$pageTitle = "Types d'absence";
require_once __DIR__ . '/includes/auth_admin.php';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) redirectWithMessage(BASE_URL.'/admin/types_absence.php','error','Token invalide.');
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $code = strtoupper(trim($_POST['code_type'] ?? ''));
        $lib  = trim($_POST['libelle_type'] ?? '');
        if (empty($code) || empty($lib)) redirectWithMessage(BASE_URL.'/admin/types_absence.php','error','Champs obligatoires manquants.');
        try {
            $db->prepare("INSERT INTO type_absence (code_type, libelle_type) VALUES (?,?)")->execute([$code,$lib]);
            redirectWithMessage(BASE_URL.'/admin/types_absence.php','success',"Type d'absence $code créé.");
        } catch (PDOException $e) {
            redirectWithMessage(BASE_URL.'/admin/types_absence.php','error','Code déjà existant.');
        }
    } elseif ($action === 'modifier') {
        $code = $_POST['code_type'] ?? '';
        $lib  = trim($_POST['libelle_type'] ?? '');
        $db->prepare("UPDATE type_absence SET libelle_type=? WHERE code_type=?")->execute([$lib,$code]);
        redirectWithMessage(BASE_URL.'/admin/types_absence.php','success',"Type $code modifié.");
    } elseif ($action === 'supprimer') {
        $code = $_POST['code_type'] ?? '';
        $cnt = $db->prepare("SELECT COUNT(*) FROM absence WHERE code_type=?");
        $cnt->execute([$code]);
        if ((int)$cnt->fetchColumn() > 0) redirectWithMessage(BASE_URL.'/admin/types_absence.php','error','Impossible : des absences utilisent ce type.');
        $db->prepare("DELETE FROM type_absence WHERE code_type=?")->execute([$code]);
        redirectWithMessage(BASE_URL.'/admin/types_absence.php','success',"Type $code supprimé.");
    }
}

$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT ta.*, COUNT(ab.id_absence) AS nb_absences
    FROM type_absence ta LEFT JOIN absence ab ON ta.code_type = ab.code_type
";
if ($search) {
    $sql .= " WHERE ta.libelle_type LIKE ? OR ta.code_type LIKE ? ";
}
$sql .= " GROUP BY ta.code_type ORDER BY ta.libelle_type ";
$stmt = $db->prepare($sql);
if ($search) {
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt->execute();
}
$types = $stmt->fetchAll();

$csrf = generateCsrfToken();
require_once __DIR__ . '/includes/header.php';
?>

<div class="card mb-3">
    <div class="card-body" style="padding:16px;">
        <form method="GET" action="" class="filter-bar">
            <div class="search-wrapper">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="text" name="search" class="search-input" placeholder="Rechercher un type d'absence..." value="<?= e($search) ?>">
            </div>
            <button type="submit" class="btn btn-primary">Rechercher</button>
            <?php if ($search): ?>
                <a href="?" class="btn btn-secondary">Effacer</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="grid-2" style="align-items:start;">
    <div class="card">
        <div class="card-header"><span class="card-title">Ajouter un type d'absence</span></div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="ajouter">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <div class="form-group">
                    <label class="form-label">Code *</label>
                    <input type="text" name="code_type" class="form-control" placeholder="Ex: MALADIE" required maxlength="10" style="text-transform:uppercase;">
                </div>
                <div class="form-group">
                    <label class="form-label">Libellé *</label>
                    <input type="text" name="libelle_type" class="form-control" placeholder="Ex: Maladie" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Créer</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">Types d'absence (<?= count($types) ?>)</span></div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Code</th><th>Libellé</th><th>Absences</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($types as $t): ?>
                        <tr>
                            <td><code><?= e($t['code_type']) ?></code></td>
                            <td><?= e($t['libelle_type']) ?></td>
                            <td><span class="badge badge-primary"><?= $t['nb_absences'] ?></span></td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <button class="btn btn-sm btn-outline"
                                        onclick="openEditAbsType('<?= e($t['code_type']) ?>','<?= e(addslashes($t['libelle_type'])) ?>')">
                                        Modifier
                                    </button>
                                    <?php if ($t['nb_absences'] == 0): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ce type ?')">
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="code_type" value="<?= e($t['code_type']) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modalEditAbsType">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <span class="modal-title">Modifier le type d'absence</span>
            <button class="modal-close" onclick="closeModal('modalEditAbsType')">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="code_type" id="editAbsTypeCode">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Libellé *</label>
                    <input type="text" name="libelle_type" id="editAbsTypeLib" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditAbsType')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditAbsType(code, lib) {
    document.getElementById('editAbsTypeCode').value = code;
    document.getElementById('editAbsTypeLib').value  = lib;
    openModal('modalEditAbsType');
}
document.querySelectorAll('.modal-overlay').forEach(o => o.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('active');
}));
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
