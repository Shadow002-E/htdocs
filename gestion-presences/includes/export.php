<?php
/**
 * IPNETP - Exportation de données en CSV
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/fonctions.php';

requireLogin();
$agent = getCurrentAgent();
$db = getDB();

$type = $_GET['type'] ?? '';

// Configuration commune des headers CSV
function setupCsvHeader($filename) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    $output = fopen('php://output', 'w');
    // UTF-8 BOM pour Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    return $output;
}

$format = $_GET['format'] ?? 'csv';

// Si format PDF, rediriger vers le template d'impression
if ($format === 'pdf') {
    header('Location: ' . BASE_URL . '/admin/report_print.php?' . $_SERVER['QUERY_STRING']);
    exit;
}

// --- 1. Export Pointages ---
if ($type === 'pointages') {
    $output = setupCsvHeader("pointages_" . date('Y-m-d') . ".csv");
    // Utilisation du point-virgule pour Excel FR
    fputcsv($output, ['Date', 'Heure', 'Type', 'Matricule', 'Nom', 'Prénom', 'Service', 'Motif Retard'], ';');

    if ($agent['is_admin']) {
        $stmt = $db->query("
            SELECT p.*, a.nom, a.prenom, s.libelle as service
            FROM pointage p 
            JOIN agent a ON p.matricule = a.matricule 
            LEFT JOIN service s ON a.code_service = s.code_service
            ORDER BY p.date_heure DESC
        ");
    } else {
        $stmt = $db->prepare("
            SELECT p.*, a.nom, a.prenom, s.libelle as service
            FROM pointage p 
            JOIN agent a ON p.matricule = a.matricule 
            LEFT JOIN service s ON a.code_service = s.code_service
            WHERE p.matricule = ?
            ORDER BY p.date_heure DESC
        ");
        $stmt->execute([$agent['matricule']]);
    }

    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            formatDate($row['date_heure'], 'd/m/Y'),
            formatDate($row['date_heure'], 'H:i:s'),
            $row['type'] === 'E' ? 'Entrée' : 'Sortie',
            $row['matricule'],
            $row['nom'],
            $row['prenom'],
            $row['service'],
            $row['motif_retard'] ?? ''
        ], ';');
    }
    fclose($output);
    exit;
}

// --- 2. Export Agents (Admin uniquement) ---
if ($type === 'agents' && $agent['is_admin']) {
    $output = setupCsvHeader("liste_agents_" . date('Y-m-d') . ".csv");
    fputcsv($output, ['Matricule', 'Nom', 'Prénom', 'Email', 'Service', 'Responsable', 'Solde Congés', 'Actif'], ';');

    $stmt = $db->query("
        SELECT a.*, s.libelle as service 
        FROM agent a 
        JOIN service s ON a.code_service = s.code_service 
        WHERE a.is_admin = FALSE 
        ORDER BY a.nom, a.prenom
    ");

    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['matricule'],
            $row['nom'],
            $row['prenom'],
            $row['email'],
            $row['service'],
            $row['est_responsable'] ? 'Oui' : 'Non',
            $row['solde_conges'],
            $row['actif'] ? 'Oui' : 'Non'
        ], ';');
    }
    fclose($output);
    exit;
}

// --- 3. Export Congés ---
if ($type === 'conges') {
    $output = setupCsvHeader("demandes_conges_" . date('Y-m-d') . ".csv");
    fputcsv($output, ['Matricule', 'Nom', 'Prénom', 'Service', 'Type', 'Début', 'Fin', 'Durée (Jours)', 'Statut', 'Date Demande'], ';');

    if ($agent['is_admin']) {
        $stmt = $db->query("
            SELECT dc.*, a.nom, a.prenom, s.libelle as service, tc.libelle as type_libelle 
            FROM demande_conge dc 
            JOIN agent a ON dc.matricule = a.matricule 
            LEFT JOIN service s ON a.code_service = s.code_service
            JOIN type_conge tc ON dc.code_type_c = tc.code_type_c 
            ORDER BY dc.date_demande DESC
        ");
    } else {
        $stmt = $db->prepare("
            SELECT dc.*, a.nom, a.prenom, s.libelle as service, tc.libelle as type_libelle 
            FROM demande_conge dc 
            JOIN agent a ON dc.matricule = a.matricule 
            LEFT JOIN service s ON a.code_service = s.code_service
            JOIN type_conge tc ON dc.code_type_c = tc.code_type_c 
            WHERE dc.matricule = ?
            ORDER BY dc.date_demande DESC
        ");
        $stmt->execute([$agent['matricule']]);
    }

    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['matricule'],
            $row['nom'],
            $row['prenom'],
            $row['service'],
            $row['type_libelle'],
            formatDate($row['date_debut']),
            formatDate($row['date_fin']),
            calculerJoursOuvrables($row['date_debut'], $row['date_fin']),
            $row['statut'],
            formatDate($row['date_demande'], 'd/m/Y H:i')
        ], ';');
    }
    fclose($output);
    exit;
}

// Fallback redirection
header('Location: ' . BASE_URL . '/dashboard.php');
exit;
