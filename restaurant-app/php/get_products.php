<?php
/**
 * API : Récupération des produits par catégorie
 * Ce script retourne la liste des produits appartenant à une catégorie spécifique.
 */

// Inclure la configuration de base de données
require_once 'config/database.php';

// Définir le header pour spécifier que la réponse est en JSON
header('Content-Type: application/json; charset=utf-8');

// Vérifier si l'ID de la catégorie est fourni
if (!isset($_GET['id_categorie']) || empty($_GET['id_categorie'])) {
    http_response_code(400); // Bad Request
    echo json_encode([
        'success' => false,
        'message' => 'L\'ID de la catégorie est requis.'
    ]);
    exit;
}

// Sécuriser l'entrée (forcer en entier)
$id_categorie = (int) $_GET['id_categorie'];

try {
    // Préparer la requête pour récupérer les produits disponibles de la catégorie
    // On utilise fetchAll avec des requêtes préparées pour la sécurité contre les injections SQL
    $stmt = $pdo->prepare("
        SELECT id_produit, nom, description, prix, image 
        FROM produit 
        WHERE id_categorie = :id_categorie AND disponible = 1
        ORDER BY nom ASC
    ");
    
    // Exécuter la requête avec le paramètre
    $stmt->execute(['id_categorie' => $id_categorie]);
    
    // Récupérer les produits
    $produits = $stmt->fetchAll();
    
    // Récupérer le nom de la catégorie pour l'affichage (optionnel mais utile pour le frontend)
    $stmtCat = $pdo->prepare("SELECT nom FROM categorie WHERE id_categorie = :id");
    $stmtCat->execute(['id' => $id_categorie]);
    $categorie = $stmtCat->fetch();
    $nom_categorie = $categorie ? $categorie['nom'] : 'Catégorie inconnue';
    
    // Retourner le résultat en format JSON
    echo json_encode([
        'success' => true,
        'categorie_nom' => $nom_categorie,
        'data' => $produits
    ]);
    
} catch (PDOException $e) {
    // En cas d'erreur de requête
    http_response_code(500); // Internal Server Error
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des produits.',
        'error_detail' => $e->getMessage() // À commenter en production
    ]);
}
?>
