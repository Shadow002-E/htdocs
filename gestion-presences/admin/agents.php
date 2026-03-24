<?php
$pageTitle = 'Gestion des agents';
require_once __DIR__ . '/includes/auth_admin.php';
$db = getDB();

// ---- Traitement AJAX toggle actif ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_toggle'])) {
    header('Content-Type: application/json');
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'Token invalide']);
        exit;
    }
    $mat = $_POST['matricule'] ?? '';
    $actif = (int)($_POST['actif'] ?? 0);
    $stmt = $db->prepare("UPDATE agent SET actif = ? WHERE matricule = ? AND is_admin = FALSE");
    $stmt->execute([$actif, $mat]);
    echo json_encode(['success' => true, 'actif' => $actif]);
    exit;
}

// ---- Traitement AJAX réinitialisation mot de passe ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_reset_pwd'])) {
    header('Content-Type: application/json');
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false]);
        exit;
    }
    $mat = $_POST['matricule'] ?? '';
    $newPwd = $_POST['new_password'] ?? '';
    if (strlen($newPwd) < 6) {
        echo json_encode(['success' => false, 'message' => 'Mot de passe trop court (min 6 caractères)']);
        exit;
    }
    $hash = password_hash($newPwd, PASSWORD_BCRYPT, ['cost' => 12]);
    $db->prepare("UPDATE agent SET mot_de_passe_hache = ? WHERE matricule = ?")->execute([$hash, $mat]);
    echo json_encode(['success' => true]);
    exit;
}

// ---- Ajout d'un agent ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        redirectWithMessage(BASE_URL . '/admin/agents.php', 'error', 'Token invalide.');
    }
    $mat      = strtoupper(trim($_POST['matricule'] ?? ''));
    $nom      = trim($_POST['nom'] ?? '');
    $prenom   = trim($_POST['prenom'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $svc      = $_POST['code_service'] ?? '';
    $resp     = isset($_POST['est_responsable']) ? 1 : 0;
    $pwd      = $_POST['mot_de_passe'] ?? '';
    $embauche = $_POST['date_embauche'] ?? date('Y-m-d');

    if (empty($mat) || empty($nom) || empty($prenom) || empty($email) || empty($svc) || empty($pwd)) {
        redirectWithMessage(BASE_URL . '/admin/agents.php', 'error', 'Tous les champs obligatoires doivent être remplis.');
    }

    $hash = password_hash($pwd, PASSWORD_BCRYPT, ['cost' => 12]);
    try {
        $db->prepare("
            INSERT INTO agent (matricule, nom, prenom, email, mot_de_passe_hache, date_embauche, code_service, est_responsable)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$mat, $nom, $prenom, $email, $hash, $embauche, $svc, $resp]);
        redirectWithMessage(BASE_URL . '/admin/agents.php', 'success', "Agent $mat créé avec succès.");
    } catch (PDOException $e) {
        redirectWithMessage(BASE_URL . '/admin/agents.php', 'error', 'Erreur : matricule ou email déjà existant.');
    }
}

// ---- Modification d'un agent ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'modifier') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        redirectWithMessage(BASE_URL . '/admin/agents.php', 'error', 'Token invalide.');
    }
    $mat    = $_POST['matricule'] ?? '';
    $nom    = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $svc    = $_POST['code_service'] ?? '';
    $resp   = isset($_POST['est_responsable']) ? 1 : 0;
    $actif  = isset($_POST['actif']) ? 1 : 0;
    $pwd    = $_POST['mot_de_passe'] ?? '';

    if (empty($nom) || empty($prenom) || empty($email) || empty($svc)) {
        redirectWithMessage(BASE_URL . '/admin/agents.php', 'error', 'Champs obligatoires manquants.');
    }

    if (!empty($pwd)) {
        $hash = password_hash($pwd, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->prepare("
            UPDATE agent SET nom=?, prenom=?, email=?, code_service=?, est_responsable=?, actif=?, mot_de_passe_hache=?
            WHERE matricule=?
        ")->execute([$nom, $prenom, $email, $svc, $resp, $actif, $hash, $mat]);
    } else {
        $db->prepare("
            UPDATE agent SET nom=?, prenom=?, email=?, code_service=?, est_responsable=?, actif=?
            WHERE matricule=?
        ")->execute([$nom, $prenom, $email, $svc, $resp, $actif, $mat]);
    }
    redirectWithMessage(BASE_URL . '/admin/agents.php', 'success', "Agent $mat modifié avec succès.");
}

// ---- Récupération des données ----
$search  = trim($_GET['search'] ?? '');
$filtreSvc = $_GET['service'] ?? '';
$filtreActif = $_GET['actif'] ?? '';

$sql = "
    SELECT a.*, s.libelle AS libelle_service
    FROM agent a JOIN service s ON a.code_service = s.code_service
    WHERE a.is_admin = FALSE
";
$params = [];
if ($search) {
    $sql .= " AND (a.nom LIKE ? OR a.prenom LIKE ? OR a.matricule LIKE ? OR a.email LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}
if ($filtreSvc) {
    $sql .= " AND a.code_service = ?";
    $params[] = $filtreSvc;
}
if ($filtreActif !== '') {
    $sql .= " AND a.actif = ?";
    $params[] = (int)$filtreActif;
}
$sql .= " ORDER BY a.nom, a.prenom";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$agents = $stmt->fetchAll();

$services = getAllServices();
$csrf = generateCsrfToken();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Barre de filtres -->
<div class="card mb-3">
    <div class="card-body" style="padding:16px;">
        <form method="GET" action="" class="filter-bar">
            <div class="search-wrapper">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="text" name="search" class="search-input" placeholder="Rechercher par nom, matricule, email..."
                    value="<?= e($search) ?>">
            </div>
            <select name="service" class="form-control" style="width:auto;min-width:160px;">
                <option value="">Tous les services</option>
                <?php foreach ($services as $s): ?>
                <option value="<?= e($s['code_service']) ?>" <?= $filtreSvc === $s['code_service'] ? 'selected' : '' ?>>
                    <?= e($s['libelle']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <select name="actif" class="form-control" style="width:auto;min-width:120px;">
                <option value="">Tous</option>
                <option value="1" <?= $filtreActif === '1' ? 'selected' : '' ?>>Actifs</option>
                <option value="0" <?= $filtreActif === '0' ? 'selected' : '' ?>>Inactifs</option>
            </select>
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="<?= BASE_URL ?>/admin/agents.php" class="btn btn-secondary">Réinitialiser</a>
            <button type="button" class="btn btn-primary" onclick="openModal('modalAjout')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Ajouter un agent
            </button>
            <div style="display:flex; gap:8px; align-items:center; margin-left: auto;">
                <span style="font-size:0.8rem; font-weight:600; color:var(--text-muted);">Liste Agents :</span>
                <a href="<?= BASE_URL ?>/includes/export.php?type=agents&format=csv" class="btn btn-outline" style="padding:8px 12px;">CSV</a>
                <a href="<?= BASE_URL ?>/includes/export.php?type=agents&format=pdf" class="btn btn-outline" style="padding:8px 12px;" target="_blank">PDF</a>
            </div>
        </form>
    </div>
</div>

<!-- Tableau des agents -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Agents (<?= count($agents) ?>)</span>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($agents)): ?>
        <div class="empty-state"><p>Aucun agent trouvé</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table" id="agentsTable">
                <thead>
                    <tr>
                        <th>Matricule</th>
                        <th>Nom & Prénom</th>
                        <th>Email</th>
                        <th>Service</th>
                        <th>Responsable</th>
                        <th>Solde</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($agents as $ag): ?>
                    <tr id="row-<?= e($ag['matricule']) ?>">
                        <td><code style="font-size:0.8rem;"><?= e($ag['matricule']) ?></code></td>
                        <td>
                            <div style="font-weight:600;"><?= e($ag['prenom'].' '.$ag['nom']) ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);"><?= formatDate($ag['date_embauche']) ?></div>
                        </td>
                        <td style="font-size:0.85rem;"><?= e($ag['email']) ?></td>
                        <td><?= e($ag['libelle_service']) ?></td>
                        <td>
                            <?= $ag['est_responsable']
                                ? '<span class="badge badge-info">Oui</span>'
                                : '<span class="badge badge-secondary">Non</span>' ?>
                        </td>
                        <td><span class="badge badge-primary"><?= $ag['solde_conges'] ?>j</span></td>
                        <td>
                            <label class="toggle-switch" title="<?= $ag['actif'] ? 'Désactiver' : 'Activer' ?>">
                                <input type="checkbox" class="toggle-actif"
                                    data-mat="<?= e($ag['matricule']) ?>"
                                    data-csrf="<?= e($csrf) ?>"
                                    <?= $ag['actif'] ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;">
                                <button class="btn btn-sm btn-outline" onclick="openEditModal(<?= htmlspecialchars(json_encode($ag), ENT_QUOTES) ?>)">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                    </svg>
                                    Modifier
                                </button>
                                <button class="btn btn-sm btn-secondary" onclick="openResetPwdModal('<?= e($ag['matricule']) ?>', '<?= e($ag['prenom'].' '.$ag['nom']) ?>')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="11" width="18" height="11" rx="2"/>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                    </svg>
                                    MDP
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Ajout -->
<div class="modal-overlay" id="modalAjout">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Ajouter un agent</span>
            <button class="modal-close" onclick="closeModal('modalAjout')">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="ajouter">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Matricule *</label>
                        <input type="text" name="matricule" class="form-control" placeholder="Ex: RH004" required maxlength="10">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date d'embauche *</label>
                        <input type="date" name="date_embauche" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prénom *</label>
                        <input type="text" name="prenom" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Service *</label>
                    <select name="code_service" class="form-control" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($services as $s): ?>
                        <option value="<?= e($s['code_service']) ?>"><?= e($s['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Mot de passe *</label>
                    <input type="password" name="mot_de_passe" class="form-control" placeholder="Minimum 6 caractères" required minlength="6">
                </div>
                <div class="form-check">
                    <input type="checkbox" name="est_responsable" id="resp_ajout">
                    <label for="resp_ajout">Responsable de service</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalAjout')">Annuler</button>
                <button type="submit" class="btn btn-primary">Créer l'agent</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modification -->
<div class="modal-overlay" id="modalModif">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Modifier l'agent</span>
            <button class="modal-close" onclick="closeModal('modalModif')">&times;</button>
        </div>
        <form method="POST" action="" data-validate>
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="matricule" id="edit_matricule">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" id="edit_nom" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prénom *</label>
                        <input type="text" name="prenom" id="edit_prenom" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" id="edit_email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Service *</label>
                    <select name="code_service" id="edit_service" class="form-control" required>
                        <?php foreach ($services as $s): ?>
                        <option value="<?= e($s['code_service']) ?>"><?= e($s['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Nouveau mot de passe</label>
                    <input type="password" name="mot_de_passe" class="form-control" placeholder="Laisser vide pour ne pas changer">
                </div>
                <div style="display:flex;gap:20px;">
                    <div class="form-check">
                        <input type="checkbox" name="est_responsable" id="edit_resp">
                        <label for="edit_resp">Responsable</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="actif" id="edit_actif">
                        <label for="edit_actif">Compte actif</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalModif')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset MDP -->
<div class="modal-overlay" id="modalResetPwd">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <span class="modal-title">Réinitialiser le mot de passe</span>
            <button class="modal-close" onclick="closeModal('modalResetPwd')">&times;</button>
        </div>
        <div class="modal-body">
            <p id="resetPwdAgent" style="margin-bottom:16px;color:var(--text-secondary);"></p>
            <div class="form-group">
                <label class="form-label">Nouveau mot de passe *</label>
                <input type="password" id="newPwdInput" class="form-control" placeholder="Minimum 6 caractères" minlength="6">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('modalResetPwd')">Annuler</button>
            <button type="button" class="btn btn-primary" id="confirmResetPwd">Réinitialiser</button>
        </div>
    </div>
</div>

<script>
const CSRF = '<?= e($csrf) ?>';

function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

// Fermer modal en cliquant overlay
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('active');
    });
});

// Ouvrir modal modification
function openEditModal(agent) {
    document.getElementById('edit_matricule').value = agent.matricule;
    document.getElementById('edit_nom').value       = agent.nom;
    document.getElementById('edit_prenom').value    = agent.prenom;
    document.getElementById('edit_email').value     = agent.email;
    document.getElementById('edit_service').value   = agent.code_service;
    document.getElementById('edit_resp').checked    = agent.est_responsable == 1;
    document.getElementById('edit_actif').checked   = agent.actif == 1;
    openModal('modalModif');
}

// Toggle actif/inactif via AJAX
document.querySelectorAll('.toggle-actif').forEach(toggle => {
    toggle.addEventListener('change', function() {
        const mat   = this.dataset.mat;
        const actif = this.checked ? 1 : 0;
        const data  = new FormData();
        data.append('ajax_toggle', '1');
        data.append('matricule', mat);
        data.append('actif', actif);
        data.append('csrf_token', CSRF);

        fetch(window.location.href, { method: 'POST', body: data })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    showToast(actif ? 'Agent activé' : 'Agent désactivé', actif ? 'success' : 'warning');
                } else {
                    this.checked = !this.checked; // Annuler
                    showToast('Erreur lors de la mise à jour', 'error');
                }
            });
    });
});

// Reset mot de passe
let resetMat = '';
function openResetPwdModal(mat, nom) {
    resetMat = mat;
    document.getElementById('resetPwdAgent').textContent = 'Agent : ' + nom + ' (' + mat + ')';
    document.getElementById('newPwdInput').value = '';
    openModal('modalResetPwd');
}

document.getElementById('confirmResetPwd').addEventListener('click', function() {
    const pwd = document.getElementById('newPwdInput').value;
    if (pwd.length < 6) { showToast('Mot de passe trop court (min 6 caractères)', 'error'); return; }
    const data = new FormData();
    data.append('ajax_reset_pwd', '1');
    data.append('matricule', resetMat);
    data.append('new_password', pwd);
    data.append('csrf_token', CSRF);

    fetch(window.location.href, { method: 'POST', body: data })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                closeModal('modalResetPwd');
                showToast('Mot de passe réinitialisé avec succès', 'success');
            } else {
                showToast(res.message || 'Erreur', 'error');
            }
        });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
