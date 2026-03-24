<?php
session_start();

// Vérifier que l'utilisateur est authentifié
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord - Administration</title>
    <link rel="stylesheet" href="css/admin-style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Le Resto Admin</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php" class="active">Tableau de bord</a>
                <a href="commandes.php">Commandes</a>
                <a href="menu.php">Menu</a>
                <a href="logout.php" class="logout-link">Déconnexion</a>
            </nav>
        </aside>
        
        <!-- Contenu Principal -->
        <main class="main-content">
            <header class="top-header">
                <h1>Tableau de bord</h1>
                <div class="user-info">
                    Connecté en tant que <strong><?= htmlspecialchars($_SESSION['admin_role'] ?? 'Admin') ?></strong>
                </div>
            </header>
            
            <div class="content-area">
                <div class="welcome-card">
                    <h2>Bienvenue dans l'espace d'administration</h2>
                    <p>Vous êtes connecté avec succès à l'interface de gestion de l'application Restaurant.</p>
                    <p style="margin-top: 15px; color: #7f8c8d; font-style: italic;">
                        Utilisez le menu latéral pour naviguer. Les modules de gestion des commandes et du menu seront développés dans les étapes à venir.
                    </p>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
