<?php
/**
 * API : Valider et enregistrer une commande
 */

require_once 'config/database.php';
header('Content-Type: application/json; charset=utf-8');

// S'assurer que la requête est en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// Récupérer le corps de la requête (JSON)
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Données invalides.']);
    exit;
}

// Validation des données de base
$num_table = isset($data['num_table']) ? (int) $data['num_table'] : 0;
$panier = isset($data['panier']) ? $data['panier'] : [];
$total_client = isset($data['total']) ? (float) $data['total'] : 0.00; // Optionnel, pour revérification
$notes = isset($data['notes']) ? trim($data['notes']) : '';

if ($num_table < 1 || $num_table > 50) {
    echo json_encode(['success' => false, 'message' => 'Numéro de table invalide (doit être entre 1 et 50).']);
    exit;
}

if (empty($panier)) {
    echo json_encode(['success' => false, 'message' => 'Le panier est vide.']);
    exit;
}

try {
    // Début de la transaction SQL
    $pdo->beginTransaction();

    // 1. Vérifier si la table existe dans la DB
    $stmtTable = $pdo->prepare("SELECT id_table FROM `tables` WHERE numero = :num LIMIT 1");
    $stmtTable->execute(['num' => $num_table]);
    $table = $stmtTable->fetch();

    if (!$table) {
        // Optionnel : l'ajouter s'il elle n'existe pas ? Pour la simulation, on suppose qu'il y en a 50 (seules 5 sont dans le dump)
        // Mais restons strict : la table doit exister. Insérons la table dynamiquement si elle n'existe pas pour la démo
        $stmtInsertTable = $pdo->prepare("INSERT INTO `tables` (numero, capacite, statut) VALUES (:num, 4, 'occupee')");
        $stmtInsertTable->execute(['num' => $num_table]);
        $id_table = $pdo->lastInsertId();
    } else {
        $id_table = $table['id_table'];
        // Marquer la table comme occupée
        $pdo->prepare("UPDATE `tables` SET statut = 'occupee' WHERE id_table = :id")->execute(['id' => $id_table]);
    }

    // 2. Créer la commande
    $stmtCmd = $pdo->prepare("
        INSERT INTO commande (id_table, total, notes, date_creation, date_modification) 
        VALUES (:id_table, :total, :notes, NOW(), NOW())
    ");
    $stmtCmd->execute([
        'id_table' => $id_table,
        'total' => $total_client, // Dans un vrai système, on devrait recalculer le total complet côté serveur ici.
        'notes' => $notes
    ]);
    
    $id_commande = $pdo->lastInsertId();

    // 3. Insérer les lignes de commande et les options
    $stmtLigne = $pdo->prepare("
        INSERT INTO lignecommande (id_commande, id_produit, quantite, prix_unitaire) 
        VALUES (:id_commande, :id_produit, :quantite, :prix_base)
    ");
    
    $stmtOption = $pdo->prepare("
        INSERT INTO lignecommande_option (id_ligne, id_option, valeur, prix_applique) 
        VALUES (:id_ligne, :id_option, :valeur, :prix)
    ");

    foreach ($panier as $item) {
        $produit = $item['produit'];
        $quantite = (int) $item['quantite'];
        $prix_base = (float) $produit['prix'];
        $options = isset($item['options']) ? $item['options'] : [];
        
        // Exécuter l'insertion de la ligne
        $stmtLigne->execute([
            'id_commande' => $id_commande,
            'id_produit' => $produit['id_produit'],
            'quantite' => $quantite,
            'prix_base' => $prix_base
        ]);
        
        $id_ligne = $pdo->lastInsertId();
        
        // Insérer les options pour cette ligne de commande
        foreach ($options as $opt) {
            $stmtOption->execute([
                'id_ligne' => $id_ligne,
                'id_option' => $opt['id'],
                'valeur' => $opt['nom'],
                'prix' => (float) $opt['prix']
            ]);
        }
    }

    // 4. Historique statut (Statut 1 = En attente par défaut)
    $stmtHisto = $pdo->prepare("
        INSERT INTO historique_statut (id_commande, id_statut_nouveau, date_changement) 
        VALUES (:id_commande, 1, NOW())
    ");
    $stmtHisto->execute(['id_commande' => $id_commande]);

    // Valider la transaction
    $pdo->commit();

    // Retourner le succès
    echo json_encode([
        'success' => true,
        'message' => 'Commande validée avec succès.',
        'id_commande' => $id_commande
    ]);

} catch (Exception $e) {
    // En cas d'erreur, annuler toute la transaction
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'enregistrement de la commande.',
        'error_detail' => $e->getMessage()
    ]);
}
?>
