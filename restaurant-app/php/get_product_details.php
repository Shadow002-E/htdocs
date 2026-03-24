<?php
/**
 * API : Récupération des détails d'un produit et ses options
 */

require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['id_produit']) || empty($_GET['id_produit'])) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'L\'ID du produit est requis.']);
    exit;
}

$id_produit = (int) $_GET['id_produit'];

try {
    // 1. Récupérer les informations de base du produit
    $stmtProd = $pdo->prepare("SELECT id_produit, nom, description, prix, image FROM produit WHERE id_produit = :id AND disponible = 1");
    $stmtProd->execute(['id' => $id_produit]);
    $produit = $stmtProd->fetch();
    
    if (!$produit) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Produit non trouvé ou indisponible.']);
        exit;
    }

    // 2. Récupérer les options associées à ce produit
    // On groupe par type (cuisson, supplement, etc.) côté client ou backend. 
    // Ici, le SQL ramène la liste à plat et on structurera si besoin en JS.
    $stmtOpt = $pdo->prepare("
        SELECT o.id_option, o.nom, o.type, o.prix_supplement, o.est_modifiable 
        FROM option_produit o
        JOIN produit_option po ON o.id_option = po.id_option
        WHERE po.id_produit = :id
        ORDER BY o.type ASC, o.nom ASC
    ");
    $stmtOpt->execute(['id' => $id_produit]);
    $options_brutes = $stmtOpt->fetchAll();
    
    // On peut regrouper les options par type côté serveur pour faciliter le travail du Front
    $options_groupees = [];
    foreach ($options_brutes as $opt) {
        $type = $opt['type'];
        if (!isset($options_groupees[$type])) {
            $options_groupees[$type] = [];
        }
        $options_groupees[$type][] = $opt;
    }

    echo json_encode([
        'success' => true,
        'produit' => $produit,
        'options' => $options_groupees
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des détails.',
        'error_detail' => $e->getMessage()
    ]);
}
?>
