<?php
session_start();
require_once '../../php/config/database.php';

header('Content-Type: application/json');

// Sécuriser l'API
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

try {
    // Récupérer les commandes du jour ou en cours (Statuts 1 à 4)
    // On trie par date de création, les plus récentes en premier
    $stmt = $pdo->query("
        SELECT c.*, s.nom as statut_nom, s.couleur as statut_couleur 
        FROM commande c
        JOIN statut_commande s ON c.statut_id = s.id_statut
        WHERE DATE(c.date_creation) = CURDATE() OR c.statut_id < 4
        ORDER BY CASE 
            WHEN c.statut_id = 1 THEN 1 -- En attente (Priorité max)
            WHEN c.statut_id = 2 THEN 2 -- En préparation
            WHEN c.statut_id = 3 THEN 3 -- Prêt
            ELSE 4 -- Servie/Annulée
        END, c.date_creation DESC
    ");
    
    $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Attacher les articles pour chaque commande
    foreach ($commandes as &$cmd) {
        $stmtArt = $pdo->prepare("
            SELECT dc.quantite, dc.prix_unitaire, dc.options_texte, p.nom as produit_nom
            FROM detail_commande dc
            JOIN produit p ON dc.produit_id = p.id_produit
            WHERE dc.commande_id = ?
        ");
        $stmtArt->execute([$cmd['id_commande']]);
        $cmd['articles'] = $stmtArt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(['success' => true, 'commandes' => $commandes]);

} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur BD : ' . $e->getMessage()]);
}
?>
