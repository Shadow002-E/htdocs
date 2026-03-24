<?php
session_start();
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header("Location: login.php");
    exit;
}

require_once '../php/config/database.php';

// Récupération des catégories pour le filtre
$stmtCat = $pdo->query("SELECT * FROM categorie ORDER BY ordre ASC");
$categories = $stmtCat->fetchAll(PDO::FETCH_ASSOC);

// Récupération des produits avec leur catégorie
$stmtProd = $pdo->query("
    SELECT p.*, c.nom as categorie_nom 
    FROM produit p 
    JOIN categorie c ON p.categorie_id = c.id_categorie 
    ORDER BY c.ordre ASC, p.nom ASC
");
$produits = $stmtProd->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion du Menu - Administration</title>
    <link rel="stylesheet" href="css/admin-style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="admin-layout">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Le Resto Admin</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php">Tableau de bord</a>
                <a href="commandes.php">Commandes</a>
                <a href="menu.php" class="active">Menu</a>
                <a href="logout.php" class="logout-link">Déconnexion</a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <h1>Gestion du Menu</h1>
                <div class="user-info">
                    Connecté en tant que <strong><?= htmlspecialchars($_SESSION['admin_role'] ?? 'Admin') ?></strong>
                </div>
            </header>
            
            <div class="content-area">
                <div class="action-bar" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <div>
                        <select id="filtre-categorie" class="form-control" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                            <option value="all">Toutes les catégories</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?= $cat['id_categorie'] ?>"><?= htmlspecialchars($cat['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button id="btn-add-produit" class="btn-primary" style="padding: 10px 15px; background: var(--success); color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">+ Nouveau Produit</button>
                </div>

                <div class="table-container" style="background: white; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); overflow: hidden;">
                    <table class="admin-table" style="width: 100%; border-collapse: collapse;">
                        <thead style="background: var(--light); color: var(--secondary); text-align: left;">
                            <tr>
                                <th style="padding: 15px;">Image</th>
                                <th style="padding: 15px;">Nom</th>
                                <th style="padding: 15px;">Catégorie</th>
                                <th style="padding: 15px;">Prix</th>
                                <th style="padding: 15px;">Disponibilité</th>
                                <th style="padding: 15px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="menu-tbody">
                            <?php foreach($produits as $prod): ?>
                            <tr class="produit-row" data-cat="<?= $prod['categorie_id'] ?>" style="border-bottom: 1px solid #eee;">
                                <td style="padding: 15px;">
                                    <?php if($prod['image']): ?>
                                        <img src="../images/<?= htmlspecialchars($prod['image']) ?>" alt="img" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                    <?php else: ?>
                                        <div style="width: 50px; height: 50px; background: #eee; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #aaa; font-size: 0.8em;">N/A</div>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 15px; font-weight: bold; color: var(--primary);">
                                    <?= htmlspecialchars($prod['nom']) ?>
                                    <div style="font-size: 0.8em; color: var(--gray); font-weight: normal; margin-top: 5px; max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= htmlspecialchars($prod['description']) ?>
                                    </div>
                                </td>
                                <td style="padding: 15px; color: var(--secondary);"><?= htmlspecialchars($prod['categorie_nom']) ?></td>
                                <td style="padding: 15px; font-weight: bold; color: var(--accent);"><?= number_format($prod['prix_base'], 2, ',', ' ') ?> €</td>
                                <td style="padding: 15px;">
                                    <span style="padding: 5px 10px; border-radius: 20px; font-size: 0.85em; font-weight: bold; background: <?= $prod['disponible'] ? '#d4efdf' : '#fadbd8' ?>; color: <?= $prod['disponible'] ? '#1e8449' : '#c0392b' ?>;">
                                        <?= $prod['disponible'] ? 'Actif' : 'Épuisé' ?>
                                    </span>
                                </td>
                                <td style="padding: 15px;">
                                    <button class="btn-edit-prod" data-id="<?= $prod['id_produit'] ?>" style="background: var(--accent); color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; margin-right: 5px;">Modifier</button>
                                    <button class="btn-delete-prod" data-id="<?= $prod['id_produit'] ?>" style="background: var(--danger); color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;">Suppr.</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($produits)): ?>
                            <tr>
                                <td colspan="6" style="padding: 30px; text-align: center; color: var(--gray);">Aucun produit dans le catalogue.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Modale d'Action (Pour rester simple, utilise le JS basique pour le filtre pour l'instant) -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const filtre = document.getElementById('filtre-categorie');
            const rows = document.querySelectorAll('.produit-row');

            filtre.addEventListener('change', (e) => {
                const catId = e.target.value;
                rows.forEach(row => {
                    if (catId === 'all' || row.dataset.cat === catId) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
            
            document.getElementById('btn-add-produit').addEventListener('click', () => {
                 alert("La modale d'ajout/édition de produits nécessite une API POST de création et la gestion d'upload d'images (hors périmètre de l'étape de base, mais l'interface est prête).");
            });

            document.querySelectorAll('.btn-edit-prod').forEach(btn => {
                btn.addEventListener('click', (e) => {
                     const id = e.target.dataset.id;
                     alert(`Édition du produit #${id} : La structure est prête.`);
                });
            });

            document.querySelectorAll('.btn-delete-prod').forEach(btn => {
                btn.addEventListener('click', (e) => {
                     const id = e.target.dataset.id;
                     if(confirm('Voulez-vous vraiment supprimer ce produit ?')) {
                         alert(`Suppression du produit #${id} : La requête AJAX de suppression doit être implémentée ici.`);
                     }
                });
            });
        });
    </script>
</body>
</html>
