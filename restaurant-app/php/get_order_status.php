<?php
/**
 * API : Suivi de commande
 * Récupère le statut actuel, les détails et l'historique d'une commande
 */

require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['id_commande']) || empty($_GET['id_commande'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Identifiant de commande manquant.']);
    exit;
}

$id_commande = (int)$_GET['id_commande'];

try {
    // 1. Récupérer les informations de la commande et son statut actuel le plus récent
    $queryCmd = "
        SELECT 
            c.id_commande, 
            c.total, 
            c.date_creation, 
            t.numero AS numero_table,
            s.id_statut,
            s.nom AS statut_actuel,
            s.couleur_hexa
        FROM commande c
        LEFT JOIN `tables` t ON c.id_table = t.id_table
        -- On joint la table d'historique pour trouver le statut le plus récent
        LEFT JOIN historique_statut hs ON hs.id_commande = c.id_commande 
            AND hs.date_changement = (SELECT MAX(date_changement) FROM historique_statut WHERE id_commande = c.id_commande)
        LEFT JOIN statut_commande s ON hs.id_statut_nouveau = s.id_statut
        WHERE c.id_commande = :id_commande
    ";
    
    $stmt = $pdo->prepare($queryCmd);
    $stmt->execute(['id_commande' => $id_commande]);
    $commande = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$commande) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Commande introuvable.']);
        exit;
    }

    // 2. Récupérer l'historique complet pour la timeline
    $queryHisto = "
        SELECT 
            hs.date_changement, 
            s.id_statut, 
            s.nom, 
            s.description, 
            s.couleur_hexa
        FROM historique_statut hs
        JOIN statut_commande s ON hs.id_statut_nouveau = s.id_statut
        WHERE hs.id_commande = :id_commande
        ORDER BY hs.date_changement ASC
    ";
    
    $stmtHisto = $pdo->prepare($queryHisto);
    $stmtHisto->execute(['id_commande' => $id_commande]);
    $historique = $stmtHisto->fetchAll(PDO::FETCH_ASSOC);

    // 3. Récupérer la liste des articles de la commande (sommaire)
    $queryArticles = "
        SELECT 
            lc.quantite, 
            lc.prix_unitaire, 
            p.nom AS produit_nom
        FROM lignecommande lc
        JOIN produit p ON lc.id_produit = p.id_produit
        WHERE lc.id_commande = :id_commande
    ";
    $stmtArticles = $pdo->prepare($queryArticles);
    $stmtArticles->execute(['id_commande' => $id_commande]);
    $articles = $stmtArticles->fetchAll(PDO::FETCH_ASSOC);


    // Succès
    echo json_encode([
        'success' => true,
        'commande' => [
            'id' => $commande['id_commande'],
            'table' => $commande['numero_table'],
            'total' => $commande['total'],
            'date_creation' => $commande['date_creation'],
            'statut_id' => $commande['id_statut'],
            'statut_nom' => $commande['statut_actuel'],
            'statut_couleur' => $commande['couleur_hexa']
        ],
        'historique' => $historique,
        'articles' => $articles
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur lors de la récupération de la commande.',
        'error' => $e->getMessage()
    ]);
}
?>
