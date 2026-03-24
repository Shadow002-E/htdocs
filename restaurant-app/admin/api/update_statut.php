<?php
session_start();
require_once '../../php/config/database.php';

header('Content-Type: application/json');

// Sécuriser l'API
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id_commande']) || !isset($data['nouveau_statut'])) {
    echo json_encode(['success' => false, 'message' => 'Données incomplètes']);
    exit;
}

$idCommande = intval($data['id_commande']);
$nouveauStatut = intval($data['nouveau_statut']);
$idAdmin = $_SESSION['admin_id'];

try {
    $pdo->beginTransaction();

    // Vérifier l'état actuel
    $stmtVerif = $pdo->prepare("SELECT statut_id FROM commande WHERE id_commande = ?");
    $stmtVerif->execute([$idCommande]);
    $actuel = $stmtVerif->fetchColumn();

    if ($actuel == $nouveauStatut) {
        throw new Exception("La commande a déjà ce statut");
    }

    // Mettre à jour la commande
    $stmtUpd = $pdo->prepare("UPDATE commande SET statut_id = ? WHERE id_commande = ?");
    $stmtUpd->execute([$nouveauStatut, $idCommande]);

    // Insérer dans l'historique
    $stmtHist = $pdo->prepare("INSERT INTO historique_statut (commande_id, statut_id) VALUES (?, ?)");
    $stmtHist->execute([$idCommande, $nouveauStatut]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Statut mis à jour']);

} catch(Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
