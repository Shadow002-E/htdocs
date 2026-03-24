<?php
$pageTitle = 'Types de congé';
require_once __DIR__ . '/includes/auth_admin.php';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) redirectWithMessage(BASE_URL.'/admin/types_conge.php','error','Token invalide.');
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $code = strtoupper(trim($_POST['code_type_c'] ?? ''));
        $lib  = trim($_POST['libelle'] ?? '');
        $max  = (int)($_POST['duree_max_jours'] ?? 0);
        if (empty($code) || empty($lib)) redirectWithMessage(BASE_URL.'/admin/types_conge.php','error','Champs obligatoires manquants.');
        try {
            $db->prepare("INSERT INTO type_conge (code_type_c, libelle, duree_max_jours) VALUES (?,?,?)")->execute([$code,$lib,$max?:null]);
            redirectWithMessage(BASE_URL.'/admin/types_conge.php','success',"Type de congé $code créé.");
        } catch (PDOException $e) {
            redirectWithMessage(BASE_URL.'/admin/types_conge.php','error','Code déjà existant.');
        }
    } elseif ($action === 'modifier') {
        $code = $_POST['code_type_c'] ?? '';
        $lib  = trim($_POST['libelle'] ?? '');
        $max  = (int)($_POST['duree_max_jours'] ?? 0);
        $db->prepare("UPDATE type_conge SET libelle=?, duree_max_jours=? WHERE code_type_c=?")->execute([$lib,$max?:null,$code]);
        redirectWithMessage(BASE_URL.'/admin/types_conge.php','success',"Type $code modifié.");
    } elseif ($action === 'supprimer') {
        $code = $_POST['code_type_c'] ?? '';
        $cnt = $db->prepare("SELECT COUNT(*) FROM demande_conge WHERE code_type_c=?");
        $cnt->execute([$code]);
        if ((int)$cnt->fetchColumn() > 0) redirectWithMessage(BASE_URL.'/admin/types_conge.php','error','Impossible : des demandes utilisent ce type.');
        $db->prepare("DELETE FROM type_conge WHERE code_type_c=?")->execute([$code]);
        redirectWithMessage(BASE_URL.'/admin/types_conge.php','success',"Type $code supprimé.");
    }
}

$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT tc.*, COUNT(dc.id_demande) AS nb_demandes
    FROM type_conge tc LEFT JOIN demande_conge dc ON tc.code_type_c = dc.code_type_c
";
if ($search) {
    $sql .= " WHERE tc.libelle LIKE ? OR tc.code_type_c LIKE ? ";
}
$sql .= " GROUP BY tc.code_type_c ORDER BY tc.libelle ";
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
                <input type="text" name="search" class="search-input" placeholder="Rechercher un type de congé..." value="<?= e($search) ?>">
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
        <div class="card-header"><span class="card-title">Ajouter un type de congé</span></div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="ajouter">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <div class="form-group">
                    <label class="form-label">Code *</label>
                    <input type="text" name="code_type_c" class="form-control" placeholder="Ex: CA" required maxlength="10" style="text-transform:uppercase;">
                </div>
                <div class="form-group">
                    <label class="form-label">Libellé *</label>
                    <input type="text" name="libelle" class="form-control" placeholder="Ex: Congé annuel" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Durée max (jours)</label>
                    <input type="number" name="duree_max_jours" class="form-control" placeholder="Laisser vide si illimité" min="1">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Créer</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">Types de congé (<?= count($types) ?>)</span></div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Code</th><th>Libellé</th><th>Durée max</th><th>Demandes</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($types as $t): ?>
                        <tr>
                            <td><code><?= e($t['code_type_c']) ?></code></td>
                            <td><?= e($t['libelle']) ?></td>
                            <td><?= $t['duree_max_jours'] ? $t['duree_max_jours'].' j.' : '<span class="text-muted">Illimité</span>' ?></td>
                            <td><span class="badge badge-primary"><?= $t['nb_demandes'] ?></span></td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <button class="btn btn-sm btn-outline"
                                        onclick="openEditType('<?= e($t['code_type_c']) ?>','<?= e(addslashes($t['libelle'])) ?>','<?= $t['duree_max_jours'] ?>')">
                                        Modifier
                                    </button>
                                    <?php if ($t['nb_demandes'] == 0): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ce type ?')">
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="code_type_c" value="<?= e($t['code_type_c']) ?>">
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

<div class="modal-overlay" id="modalEditType">
    <div class="modal" style="max-width:420px;">
        <div class="modal-header">
            <span class="modal-title">Modifier le type de congé</span>
            <button class="modal-close" onclick="closeModal('modalEditType')">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="code_type_c" id="editTypeCode">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Libellé *</label>
                    <input type="text" name="libelle" id="editTypeLib" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Durée max (jours)</label>
                    <input type="number" name="duree_max_jours" id="editTypeMax" class="form-control" min="1">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditType')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditType(code, lib, max) {
    document.getElementById('editTypeCode').value = code;
    document.getElementById('editTypeLib').value  = lib;
    document.getElementById('editTypeMax').value  = max || '';
    openModal('modalEditType');
}
document.querySelectorAll('.modal-overlay').forEach(o => o.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('active');
}));
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
