<?php
$pageTitle = 'Validation des demandes';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/fonctions.php';

requireResponsable();
$agent = getCurrentAgent();
$db    = getDB();
$mat   = $agent['matricule'];
$svc   = $agent['code_service'];

// Traitement d'une validation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        redirectWithMessage(BASE_URL . '/validation.php', 'error', 'Token de sécurité invalide.');
    }

    $type       = $_POST['type'] ?? '';       // 'conge' ou 'absence'
    $id         = (int)($_POST['id'] ?? 0);
    $action     = $_POST['decision'] ?? '';   // 'valider' ou 'refuser'
    $commentaire = trim($_POST['commentaire'] ?? '');
    $statut     = $action === 'valider' ? 'validee' : 'refusee';

    if ($type === 'conge' && $id > 0) {
        // Vérifier que la demande appartient au service du responsable
        $stmtCheck = $db->prepare("
            SELECT dc.*, a.code_service, a.solde_conges
            FROM demande_conge dc
            JOIN agent a ON dc.matricule = a.matricule
            WHERE dc.id_demande = ? AND a.code_service = ? AND dc.statut = 'en_attente'
        ");
        $stmtCheck->execute([$id, $svc]);
        $demande = $stmtCheck->fetch();

        if ($demande) {
            if ($statut === 'validee') {
                $jours = calculerJoursOuvrables($demande['date_debut'], $demande['date_fin']);
                if ($jours > $demande['solde_conges']) {
                    redirectWithMessage(BASE_URL . '/validation.php', 'error', 'Solde insuffisant pour valider cette demande.');
                }
                // Transaction : valider + déduire solde
                $db->beginTransaction();
                try {
                    $db->prepare("
                        UPDATE demande_conge
                        SET statut = 'validee', matricule_validateur = ?, commentaire_validateur = ?
                        WHERE id_demande = ?
                    ")->execute([$mat, $commentaire, $id]);

                    $db->prepare("
                        UPDATE agent SET solde_conges = solde_conges - ? WHERE matricule = ?
                    ")->execute([$jours, $demande['matricule']]);

                    $db->commit();
                    redirectWithMessage(BASE_URL . '/validation.php', 'success', 'Congé validé. Solde mis à jour.');
                } catch (Exception $e) {
                    $db->rollBack();
                    redirectWithMessage(BASE_URL . '/validation.php', 'error', 'Erreur lors de la validation.');
                }
            } else {
                $db->prepare("
                    UPDATE demande_conge
                    SET statut = 'refusee', matricule_validateur = ?, commentaire_validateur = ?
                    WHERE id_demande = ?
                ")->execute([$mat, $commentaire, $id]);
                redirectWithMessage(BASE_URL . '/validation.php', 'success', 'Demande de congé refusée.');
            }
        }
    } elseif ($type === 'absence' && $id > 0) {
        $stmtCheck = $db->prepare("
            SELECT ab.* FROM absence ab
            JOIN agent a ON ab.matricule = a.matricule
            WHERE ab.id_absence = ? AND a.code_service = ? AND ab.statut_validation = 'en_attente'
        ");
        $stmtCheck->execute([$id, $svc]);
        $absence = $stmtCheck->fetch();

        if ($absence) {
            $db->prepare("
                UPDATE absence SET statut_validation = ?, commentaire_validateur = ?
                WHERE id_absence = ?
            ")->execute([$statut, $commentaire, $id]);
            $msg = $statut === 'validee' ? 'Absence validée.' : 'Absence refusée.';
            redirectWithMessage(BASE_URL . '/validation.php', 'success', $msg);
        }
    }
}

$csrf = generateCsrfToken();

// Demandes de congé en attente pour ce service
$stmtC = $db->prepare("
    SELECT dc.*, a.nom, a.prenom, a.matricule AS mat_agent, tc.libelle AS type_libelle
    FROM demande_conge dc
    JOIN agent a ON dc.matricule = a.matricule
    JOIN type_conge tc ON dc.code_type_c = tc.code_type_c
    WHERE dc.statut = 'en_attente' AND a.code_service = ?
    ORDER BY dc.date_demande ASC
");
$stmtC->execute([$svc]);
$congesEnAttente = $stmtC->fetchAll();

// Absences en attente pour ce service
$stmtA = $db->prepare("
    SELECT ab.*, a.nom, a.prenom, a.matricule AS mat_agent, ta.libelle_type
    FROM absence ab
    JOIN agent a ON ab.matricule = a.matricule
    JOIN type_absence ta ON ab.code_type = ta.code_type
    WHERE ab.statut_validation = 'en_attente' AND a.code_service = ?
    ORDER BY ab.date_declaration ASC
");
$stmtA->execute([$svc]);
$absencesEnAttente = $stmtA->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Tabs -->
<div class="tabs">
    <button class="tab-btn active" onclick="switchTab('conges', this)">
        Congés
        <?php if (count($congesEnAttente) > 0): ?>
        <span class="nav-badge" style="position:static;margin-left:6px;"><?= count($congesEnAttente) ?></span>
        <?php endif; ?>
    </button>
    <button class="tab-btn" onclick="switchTab('absences', this)">
        Absences
        <?php if (count($absencesEnAttente) > 0): ?>
        <span class="nav-badge" style="position:static;margin-left:6px;"><?= count($absencesEnAttente) ?></span>
        <?php endif; ?>
    </button>
</div>

<!-- Onglet Congés -->
<div class="tab-content active" id="tab-conges">
    <?php if (empty($congesEnAttente)): ?>
    <div class="card">
        <div class="empty-state" style="padding:48px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <polyline points="9 11 12 14 22 4"/>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
            </svg>
            <h3>Aucune demande de congé en attente</h3>
            <p>Toutes les demandes ont été traitées.</p>
        </div>
    </div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:16px;">
        <?php foreach ($congesEnAttente as $dc): ?>
        <?php $jours = calculerJoursOuvrables($dc['date_debut'], $dc['date_fin']); ?>
        <div class="card">
            <div class="card-header">
                <div>
                    <span class="card-title"><?= e($dc['prenom'] . ' ' . $dc['nom']) ?></span>
                    <span style="color:var(--text-muted);font-size:0.8rem;margin-left:8px;"><?= e($dc['mat_agent']) ?></span>
                </div>
                <span class="badge badge-warning">En attente</span>
            </div>
            <div class="card-body">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px;">
                    <div><span class="form-label">Type</span><br><strong><?= e($dc['type_libelle']) ?></strong></div>
                    <div><span class="form-label">Début</span><br><strong><?= formatDate($dc['date_debut']) ?></strong></div>
                    <div><span class="form-label">Fin</span><br><strong><?= formatDate($dc['date_fin']) ?></strong></div>
                    <div><span class="form-label">Durée</span><br><strong><?= $jours ?> jour(s) ouvrable(s)</strong></div>
                    <div><span class="form-label">Demandé le</span><br><strong><?= formatDate($dc['date_demande'], 'd/m/Y H:i') ?></strong></div>
                </div>
                <?php if ($dc['motif']): ?>
                <div style="background:var(--bg);padding:10px 14px;border-radius:var(--radius-sm);margin-bottom:16px;font-size:0.875rem;">
                    <strong>Motif :</strong> <?= e($dc['motif']) ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="" class="validation-form">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="type" value="conge">
                    <input type="hidden" name="id" value="<?= $dc['id_demande'] ?>">
                    <div class="form-group">
                        <label class="form-label">Commentaire (optionnel)</label>
                        <input type="text" name="commentaire" class="form-control" placeholder="Ajouter un commentaire...">
                    </div>
                    <div style="display:flex;gap:10px;">
                        <button type="submit" name="decision" value="valider" class="btn btn-success"
                            onclick="return confirm('Valider cette demande de congé ?')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            Valider
                        </button>
                        <button type="submit" name="decision" value="refuser" class="btn btn-danger"
                            onclick="return confirm('Refuser cette demande de congé ?')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                            Refuser
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Onglet Absences -->
<div class="tab-content" id="tab-absences">
    <?php if (empty($absencesEnAttente)): ?>
    <div class="card">
        <div class="empty-state" style="padding:48px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
            </svg>
            <h3>Aucune absence en attente</h3>
            <p>Toutes les absences ont été traitées.</p>
        </div>
    </div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:16px;">
        <?php foreach ($absencesEnAttente as $ab): ?>
        <div class="card">
            <div class="card-header">
                <div>
                    <span class="card-title"><?= e($ab['prenom'] . ' ' . $ab['nom']) ?></span>
                    <span style="color:var(--text-muted);font-size:0.8rem;margin-left:8px;"><?= e($ab['mat_agent']) ?></span>
                </div>
                <span class="badge badge-warning">En attente</span>
            </div>
            <div class="card-body">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px;">
                    <div><span class="form-label">Type</span><br><strong><?= e($ab['libelle_type']) ?></strong></div>
                    <div><span class="form-label">Début</span><br><strong><?= formatDate($ab['date_debut']) ?></strong></div>
                    <div><span class="form-label">Fin</span><br><strong><?= formatDate($ab['date_fin']) ?></strong></div>
                    <div><span class="form-label">Déclaré le</span><br><strong><?= formatDateTime($ab['date_declaration']) ?></strong></div>
                </div>
                <?php if ($ab['motif']): ?>
                <div style="background:var(--bg);padding:10px 14px;border-radius:var(--radius-sm);margin-bottom:12px;font-size:0.875rem;">
                    <strong>Motif :</strong> <?= e($ab['motif']) ?>
                </div>
                <?php endif; ?>
                <?php if ($ab['justificatif']): ?>
                <div style="margin-bottom:16px;">
                    <a href="<?= UPLOAD_URL . e($ab['justificatif']) ?>" target="_blank" class="btn btn-sm btn-outline">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                            <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                        </svg>
                        Voir le justificatif
                    </a>
                </div>
                <?php endif; ?>

                <form method="POST" action="" class="validation-form">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="type" value="absence">
                    <input type="hidden" name="id" value="<?= $ab['id_absence'] ?>">
                    <div class="form-group">
                        <label class="form-label">Commentaire (optionnel)</label>
                        <input type="text" name="commentaire" class="form-control" placeholder="Ajouter un commentaire...">
                    </div>
                    <div style="display:flex;gap:10px;">
                        <button type="submit" name="decision" value="valider" class="btn btn-success"
                            onclick="return confirm('Valider cette absence ?')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            Valider
                        </button>
                        <button type="submit" name="decision" value="refuser" class="btn btn-danger"
                            onclick="return confirm('Refuser cette absence ?')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                            Refuser
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
