<?php
$pageTitle = "Générateur d'Attestations";
require_once __DIR__ . '/includes/header.php';
$db = getDB();

$agents = $db->query("SELECT matricule, nom, prenom FROM agent WHERE is_admin = FALSE ORDER BY nom, prenom")->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <span class="card-title">Générer une Attestation de Stage</span>
    </div>
    <div class="card-body">
        <p class="text-secondary mb-3">Sélectionnez un agent et remplissez les détails du stage pour générer un document PDF</p>
        
        <form action="attestation_print.php" method="GET" target="_blank" data-validate>
            <div class="form-group">
                <label class="form-label">Stagiaire (Agent) *</label>
                <select name="matricule" class="form-control" required>
                    <option value="">-- Sélectionner un agent --</option>
                    <?php foreach ($agents as $a): ?>
                        <option value="<?= e($a['matricule']) ?>"><?= e($a['nom'] . ' ' . $a['prenom']) ?> (<?= e($a['matricule']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Date de début *</label>
                    <input type="date" name="date_debut" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Date de fin *</label>
                    <input type="date" name="date_fin" class="form-control" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Responsable Signataire *</label>
                <input type="text" name="signataire" class="form-control" placeholder="Ex: M. KOUASSUI, Chef du Service Informatique" required>
            </div>

            <div class="form-group">
                <label class="form-label">Lieu de signature</label>
                <input type="text" name="lieu" class="form-control" value="Abidjan">
            </div>

            <button type="submit" class="btn btn-primary btn-lg">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>
                </svg>
                Générer et Imprimer
            </button>
        </form>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">
        <span class="card-title">Aperçu du format</span>
    </div>
    <div class="card-body">
        <div style="border: 1px solid var(--border); padding: 20px; background: #f9f9f9; border-radius: var(--radius-sm); text-align: center;">
            <p class="text-muted" style="font-size: 0.85rem;">Le document sera généré au format A4 avec le logo institutionnel en filigrane (watermark) à 15% d'opacité, conformément aux normes de l'IPNETP.</p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
