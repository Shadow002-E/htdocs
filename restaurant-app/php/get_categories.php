<?php
/**
 * API : Récupération des catégories
 * Ce script retourne la liste des catégories triée par ordre d'affichage en JSON.
 */

// Inclure la configuration de base de données
require_once 'config/database.php';

// Définir le header pour spécifier que la réponse est en JSON
header('Content-Type: application/json; charset=utf-8');

try {
    // Préparer et exécuter la requête pour sélectionner toutes les catégories
    // On trie par la colonne 'ordre' pour respecter l'affichage souhaité
    $stmt = $pdo->query("SELECT id_categorie, nom, description FROM categorie ORDER BY ordre ASC");
    
    // Récupérer toutes les lignes (tableau associatif car configuré ainsi dans PDO)
    $categories = $stmt->fetchAll();
    
    // Retourner le résultat en format JSON
    echo json_encode([
        'success' => true,
        'data' => $categories
    ]);
    
} catch (PDOException $e) {
    // En cas d'erreur de requête
    // Note: En production, on évite d'exposer les détails de l'erreur SQL
    http_response_code(500); // Internal Server Error
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des catégories.',
        'error_detail' => $e->getMessage() // À commenter en production
    ]);
}
?>
