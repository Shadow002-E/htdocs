<?php
session_start();
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Commandes - Administration</title>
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
                <a href="commandes.php" class="active">Commandes</a>
                <a href="menu.php">Menu</a>
                <a href="logout.php" class="logout-link">Déconnexion</a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <h1>Gestion des Commandes (Temps Réel)</h1>
                <div class="user-info">
                    Connecté en tant que <strong><?= htmlspecialchars($_SESSION['admin_role'] ?? 'Admin') ?></strong>
                </div>
            </header>
            
            <div class="content-area">
                <div class="kanban-board" id="board-commandes">
                    <!-- Colonnes Kanban générées via JavaScript -->
                    <div class="kanban-column" id="col-1">
                        <h3>En Attente</h3>
                        <div class="kanban-list"></div>
                    </div>
                    <div class="kanban-column" id="col-2">
                        <h3>En Préparation</h3>
                        <div class="kanban-list"></div>
                    </div>
                    <div class="kanban-column" id="col-3">
                        <h3>Prêt</h3>
                        <div class="kanban-list"></div>
                    </div>
                    <div class="kanban-column" id="col-4">
                        <h3>Servie</h3>
                        <div class="kanban-list"></div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modale pour changer le statut si pas Drag&Drop (ou boutons direct) -->
    
    <script src="js/admin-script.js"></script>
</body>
</html>
