<?php
$pageTitle = 'Gestion des services';
require_once __DIR__ . '/includes/auth_admin.php';
$db = getDB();

// Ajout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajouter') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) redirectWithMessage(BASE_URL.'/admin/services.php','error','Token invalide.');
    $code = strtoupper(trim($_POST['code_service'] ?? ''));
    $lib  = trim($_POST['libelle'] ?? '');
    if (empty($code) || empty($lib)) redirectWithMessage(BASE_URL.'/admin/services.php','error','Champs obligatoires manquants.');
    try {
        $db->prepare("INSERT INTO service (code_service, libelle) VALUES (?, ?)")->execute([$code, $lib]);
        redirectWithMessage(BASE_URL.'/admin/services.php','success',"Service $code créé.");
    } catch (PDOException $e) {
        redirectWithMessage(BASE_URL.'/admin/services.php','error','Code service déjà existant.');
    }
}

// Modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'modifier') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) redirectWithMessage(BASE_URL.'/admin/services.php','error','Token invalide.');
    $code = $_POST['code_service'] ?? '';
    $lib  = trim($_POST['libelle'] ?? '');
    if (empty($lib)) redirectWithMessage(BASE_URL.'/admin/services.php','error','Libellé obligatoire.');
    $db->prepare("UPDATE service SET libelle = ? WHERE code_service = ?")->execute([$lib, $code]);
    redirectWithMessage(BASE_URL.'/admin/services.php','success',"Service $code modifié.");
}

// Suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'supprimer') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) redirectWithMessage(BASE_URL.'/admin/services.php','error','Token invalide.');
    $code = $_POST['code_service'] ?? '';
    
    // Vérifier qu'aucun agent n'est lié
    $stmtCount = $db->prepare("SELECT COUNT(*) FROM agent WHERE code_service = ?");
    $stmtCount->execute([$code]);
    if ((int)$stmtCount->fetchColumn() > 0) {
        redirectWithMessage(BASE_URL.'/admin/services.php','error','Impossible de supprimer : des agents sont affectés à ce service.');
    }
    
    $db->prepare("DELETE FROM service WHERE code_service = ?")->execute([$code]);
    redirectWithMessage(BASE_URL.'/admin/services.php','success',"Service $code supprimé.");
}

$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT s.*, COUNT(a.matricule) AS nb_agents
    FROM service s LEFT JOIN agent a ON s.code_service = a.code_service
";
if ($search) {
    $sql .= " WHERE s.libelle LIKE ? OR s.code_service LIKE ? ";
}
$sql .= " GROUP BY s.code_service ORDER BY s.libelle ";
$stmt = $db->prepare($sql);
if ($search) {
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt->execute();
}
$services = $stmt->fetchAll();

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
                <input type="text" name="search" class="search-input" placeholder="Rechercher un service..." value="<?= e($search) ?>">
            </div>
            <button type="submit" class="btn btn-primary">Rechercher</button>
            <?php if ($search): ?>
                <a href="?" class="btn btn-secondary">Effacer</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="grid-2" style="align-items:start;">
    <!-- Formulaire ajout -->
    <div class="card">
        <div class="card-header"><span class="card-title">Ajouter un service</span></div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="ajouter">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <div class="form-group">
                    <label class="form-label">Code service *</label>
                    <input type="text" name="code_service" class="form-control" placeholder="Ex: COMPTA" required maxlength="10" style="text-transform:uppercase;">
                    <div class="form-text">Maximum 10 caractères, sera mis en majuscules</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Libellé *</label>
                    <input type="text" name="libelle" class="form-control" placeholder="Ex: Comptabilité" required maxlength="100">
                </div>
                <button type="submit" class="btn btn-primary btn-block">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    Créer le service
                </button>
            </form>
        </div>
    </div>

    <!-- Liste des services -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Services (<?= count($services) ?>)</span>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Code</th><th>Libellé</th><th>Agents</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($services as $s): ?>
                        <tr>
                            <td><code><?= e($s['code_service']) ?></code></td>
                            <td><?= e($s['libelle']) ?></td>
                            <td><span class="badge badge-primary"><?= $s['nb_agents'] ?></span></td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <button class="btn btn-sm btn-outline"
                                        onclick="openEditService('<?= e($s['code_service']) ?>','<?= e(addslashes($s['libelle'])) ?>')">
                                        Modifier
                                    </button>
                                    <?php if ($s['nb_agents'] == 0): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ce service ?')">
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="code_service" value="<?= e($s['code_service']) ?>">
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

<!-- Modal modification -->
<div class="modal-overlay" id="modalEditService">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <span class="modal-title">Modifier le service</span>
            <button class="modal-close" onclick="closeModal('modalEditService')">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="code_service" id="editSvcCode">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Code</label>
                    <input type="text" id="editSvcCodeDisplay" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Libellé *</label>
                    <input type="text" name="libelle" id="editSvcLib" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditService')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditService(code, lib) {
    document.getElementById('editSvcCode').value = code;
    document.getElementById('editSvcCodeDisplay').value = code;
    document.getElementById('editSvcLib').value = lib;
    openModal('modalEditService');
}
document.querySelectorAll('.modal-overlay').forEach(o => o.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('active');
}));
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
