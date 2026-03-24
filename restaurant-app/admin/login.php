<?php
session_start();
require_once '../php/config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = $_POST['identifiant'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!empty($identifiant) && !empty($password)) {
        // Préparer la requête pour éviter les injections SQL
        $stmt = $pdo->prepare("SELECT * FROM administrateur WHERE identifiant = :identifiant");
        $stmt->execute(['identifiant' => $identifiant]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vérification du mot de passe hashé
        if ($admin && password_verify($password, $admin['mot_de_passe'])) {
            // Regénérer l'ID de session pour des raisons de sécurité (empêche de fixer une session)
            session_regenerate_id(true);
            
            $_SESSION['admin_auth'] = true;
            $_SESSION['admin_id'] = $admin['id_admin'];
            $_SESSION['admin_role'] = $admin['role'];
            
            // Rediriger vers le tableau de bord
            header("Location: index.php");
            exit;
        } else {
            $error = 'Identifiant ou mot de passe incorrect.';
        }
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion Administration - Le Resto</title>
    <link rel="stylesheet" href="css/admin-style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body class="login-body">
    <div class="login-card">
        <div class="login-header">
            <h2>Administration</h2>
            <p>Connectez-vous pour gérer le restaurant</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="identifiant">Identifiant</label>
                <input type="text" id="identifiant" name="identifiant" required autocomplete="username">
            </div>
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn-block">Se connecter</button>
        </form>
        <div style="text-align: center; margin-top: 15px;">
            <a href="../index.html" style="color: #7f8c8d; text-decoration: none; font-size: 0.9em;">Retour à l'application cliente</a>
        </div>
    </div>
</body>
</html>
