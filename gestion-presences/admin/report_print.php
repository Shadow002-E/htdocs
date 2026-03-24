<?php
/**
 * IPNETP - Template d'impression de rapports (PDF)
 * Format A4 Paysage
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fonctions.php';

requireLogin();
$agent = getCurrentAgent();
$db = getDB();

$type = $_GET['type'] ?? '';
$data = [];
$title = '';
$headers = [];

if ($type === 'pointages') {
    $title = "Rapport des Pointages";
    $headers = ['Date', 'Heure', 'Type', 'Matricule', 'Nom & Prénom', 'Service', 'Motif'];
    
    if ($agent['is_admin']) {
        $stmt = $db->query("
            SELECT p.*, a.nom, a.prenom, s.libelle as service
            FROM pointage p 
            JOIN agent a ON p.matricule = a.matricule 
            LEFT JOIN service s ON a.code_service = s.code_service
            ORDER BY p.date_heure DESC LIMIT 100
        ");
    } else {
        $stmt = $db->prepare("
            SELECT p.*, a.nom, a.prenom, s.libelle as service
            FROM pointage p 
            JOIN agent a ON p.matricule = a.matricule 
            LEFT JOIN service s ON a.code_service = s.code_service
            WHERE p.matricule = ?
            ORDER BY p.date_heure DESC LIMIT 100
        ");
        $stmt->execute([$agent['matricule']]);
    }
    while ($row = $stmt->fetch()) {
        $data[] = [
            formatDate($row['date_heure'], 'd/m/Y'),
            formatDate($row['date_heure'], 'H:i:s'),
            $row['type'] === 'E' ? 'Entrée' : 'Sortie',
            $row['matricule'],
            $row['nom'] . ' ' . $row['prenom'],
            $row['service'] ?? '-',
            $row['motif_retard'] ?? '-'
        ];
    }
} elseif ($type === 'conges') {
    $title = "Rapport des Demandes de Congés";
    $headers = ['Matricule', 'Agent', 'Service', 'Type', 'Début', 'Fin', 'Jours', 'Statut'];

    if ($agent['is_admin']) {
        $stmt = $db->query("
            SELECT dc.*, a.nom, a.prenom, s.libelle as service, tc.libelle as type_libelle 
            FROM demande_conge dc 
            JOIN agent a ON dc.matricule = a.matricule 
            LEFT JOIN service s ON a.code_service = s.code_service
            JOIN type_conge tc ON dc.code_type_c = tc.code_type_c 
            ORDER BY dc.date_demande DESC LIMIT 100
        ");
    } else {
        $stmt = $db->prepare("
            SELECT dc.*, a.nom, a.prenom, s.libelle as service, tc.libelle as type_libelle 
            FROM demande_conge dc 
            JOIN agent a ON dc.matricule = a.matricule 
            LEFT JOIN service s ON a.code_service = s.code_service
            JOIN type_conge tc ON dc.code_type_c = tc.code_type_c 
            WHERE dc.matricule = ?
            ORDER BY dc.date_demande DESC LIMIT 100
        ");
        $stmt->execute([$agent['matricule']]);
    }
    while ($row = $stmt->fetch()) {
        $data[] = [
            $row['matricule'],
            $row['nom'] . ' ' . $row['prenom'],
            $row['service'] ?? '-',
            $row['type_libelle'],
            formatDate($row['date_debut']),
            formatDate($row['date_fin']),
            calculerJoursOuvrables($row['date_debut'], $row['date_fin']),
            $row['statut']
        ];
    }
}

if (empty($data)) {
    die("Aucune donnée à afficher.");
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= $title ?></title>
    <style>
        @page { size: A4 landscape; margin: 15mm; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; line-height: 1.4; margin: 0; }
        .header { display: flex; justify-content: space-between; align-items: start; border-bottom: 2px solid #1565C0; padding-bottom: 10px; margin-bottom: 20px; }
        .logo { height: 50px; }
        .inst-info { text-align: right; font-size: 0.8rem; }
        h1 { color: #1565C0; font-size: 1.5rem; text-align: center; margin-bottom: 25px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th { background-color: #f0f4f8; color: #1565C0; font-weight: 700; text-align: left; padding: 10px; border: 1px solid #d1d9e6; }
        td { padding: 8px 10px; border: 1px solid #d1d9e6; }
        tr:nth-child(even) { background-color: #fafbfc; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 0.75rem; color: #777; padding: 10px 0; border-top: 1px solid #eee; }
        .badge { padding: 2px 6px; border-radius: 4px; font-size: 0.75rem; font-weight: 600; }
        .badge-validee { background: #e8f5e9; color: #2e7d32; }
        .badge-refusee { background: #ffebee; color: #c62828; }
        .badge-en_attente { background: #fff3e0; color: #e65100; }
        @media print {
            .no-print { display: none; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body onload="if(window.location.search.includes('print=1')) window.print()">
    
    <div class="no-print" style="background:#f8fafc; padding: 10px 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
        <span>Visualisation du rapport (A4 Paysage)</span>
        <button onclick="window.print()" style="background:#1565C0; color:white; border:none; padding:8px 16px; border-radius:4px; cursor:pointer; font-weight:600;">Imprimer le rapport</button>
    </div>

    <div class="header">
        <img src="<?= BASE_URL ?>/assets/img/login-ipnetp.png" alt="IPNETP" class="logo">
        <div class="inst-info">
            <strong>IPNETP</strong><br>
            Gestion des Présences et Congés<br>
            Date : <?= date('d/m/Y H:i') ?>
        </div>
    </div>

    <h1><?= $title ?></h1>

    <table>
        <thead>
            <tr>
                <?php foreach ($headers as $h): ?>
                    <th><?= $h ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data as $row): ?>
            <tr>
                <?php foreach ($row as $key => $cell): ?>
                    <td>
                        <?php if ($headers[$key] === 'Statut'): ?>
                            <span class="badge badge-<?= $cell ?>"><?= ucfirst(str_replace('_', ' ', $cell)) ?></span>
                        <?php else: ?>
                            <?= e($cell) ?>
                        <?php endif; ?>
                    </td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer">
        IPNETP – Rapport généré automatiquement le <?= date('d/m/Y \à H:i') ?> – Page 1 / 1
    </div>

</body>
</html>
