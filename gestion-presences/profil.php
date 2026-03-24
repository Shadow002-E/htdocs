<?php
$pageTitle = 'Mon profil';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/fonctions.php';

requireLogin();
$agent = getCurrentAgent();
$db    = getDB();
$mat   = $agent['matricule'];

// Traitement changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        redirectWithMessage(BASE_URL . '/profil.php', 'error', 'Token de sécurité invalide.');
    }

    $ancienMdp  = $_POST['ancien_mdp'] ?? '';
    $nouveauMdp = $_POST['nouveau_mdp'] ?? '';
    $confirmMdp = $_POST['confirm_mdp'] ?? '';

    $agentData = getAgentByMatricule($mat);

    if (!password_verify($ancienMdp, $agentData['mot_de_passe_hache'])) {
        redirectWithMessage(BASE_URL . '/profil.php', 'error', 'Ancien mot de passe incorrect.');
    }
    if (strlen($nouveauMdp) < 6) {
        redirectWithMessage(BASE_URL . '/profil.php', 'error', 'Le nouveau mot de passe doit contenir au moins 6 caractères.');
    }
    if ($nouveauMdp !== $confirmMdp) {
        redirectWithMessage(BASE_URL . '/profil.php', 'error', 'Les mots de passe ne correspondent pas.');
    }

    $hash = password_hash($nouveauMdp, PASSWORD_BCRYPT, ['cost' => 12]);
    $db->prepare("UPDATE agent SET mot_de_passe_hache = ? WHERE matricule = ?")->execute([$hash, $mat]);
    redirectWithMessage(BASE_URL . '/profil.php', 'success', 'Mot de passe modifié avec succès.');
}

$agentData = getAgentByMatricule($mat);
$csrf = generateCsrfToken();

require_once __DIR__ . '/includes/header.php';
?>

<div class="grid-2" style="align-items:start;">
    <!-- Informations personnelles -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Informations personnelles</span>
        </div>
        <div class="card-body">
            <div style="display:flex;align-items:center;gap:20px;margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid var(--border);">
                <div style="width:72px;height:72px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.6rem;font-weight:700;color:white;flex-shrink:0;">
                    <?= strtoupper(substr($agentData['prenom'], 0, 1) . substr($agentData['nom'], 0, 1)) ?>
                </div>
                <div>
                    <h3 style="font-size:1.2rem;font-weight:700;"><?= e($agentData['prenom'] . ' ' . $agentData['nom']) ?></h3>
                    <p style="color:var(--text-secondary);font-size:0.875rem;"><?= e($agentData['email']) ?></p>
                    <div style="margin-top:6px;">
                        <?php if ($agentData['is_admin']): ?>
                        <span class="badge badge-primary">Administrateur</span>
                        <?php elseif ($agentData['est_responsable']): ?>
                        <span class="badge badge-info">Responsable de service</span>
                        <?php else: ?>
                        <span class="badge badge-secondary">Agent</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div style="display:grid;gap:14px;">
                <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);">
                    <span style="color:var(--text-secondary);font-size:0.85rem;">Matricule</span>
                    <strong><?= e($agentData['matricule']) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);">
                    <span style="color:var(--text-secondary);font-size:0.85rem;">Service</span>
                    <strong><?= e($agentData['libelle_service']) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);">
                    <span style="color:var(--text-secondary);font-size:0.85rem;">Date d'embauche</span>
                    <strong><?= formatDate($agentData['date_embauche']) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;padding:10px 0;">
                    <span style="color:var(--text-secondary);font-size:0.85rem;">Solde de congés</span>
                    <strong style="color:var(--primary);"><?= $agentData['solde_conges'] ?> jour(s)</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Changement de mot de passe -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Changer le mot de passe</span>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div class="form-group">
                    <label class="form-label" for="ancien_mdp">Mot de passe actuel *</label>
                    <input type="password" name="ancien_mdp" id="ancien_mdp" class="form-control"
                        placeholder="••••••••" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="nouveau_mdp">Nouveau mot de passe *</label>
                    <input type="password" name="nouveau_mdp" id="nouveau_mdp" class="form-control"
                        placeholder="Minimum 6 caractères" required minlength="6">
                    <div class="form-text">Au moins 6 caractères</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_mdp">Confirmer le nouveau mot de passe *</label>
                    <input type="password" name="confirm_mdp" id="confirm_mdp" class="form-control"
                        placeholder="••••••••" required>
                    <div id="matchMsg" style="font-size:0.78rem;margin-top:4px;"></div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    Modifier le mot de passe
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Vérification en temps réel de la correspondance des mots de passe
document.getElementById('confirm_mdp').addEventListener('input', function() {
    const nouveau = document.getElementById('nouveau_mdp').value;
    const msg = document.getElementById('matchMsg');
    if (this.value === '') { msg.textContent = ''; return; }
    if (this.value === nouveau) {
        msg.textContent = '✓ Les mots de passe correspondent';
        msg.style.color = 'var(--success)';
    } else {
        msg.textContent = '✗ Les mots de passe ne correspondent pas';
        msg.style.color = 'var(--danger)';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
