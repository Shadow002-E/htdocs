<?php
require_once __DIR__ . '/includes/config.php';

echo "<h1>Réinitialisation de TOUS les comptes IPNETP</h1>";

try {
    $db = getDB();
    
    // Hashs générés localement
    $hashAdmin = password_hash('admin123', PASSWORD_BCRYPT);
    $hashTest = password_hash('test123', PASSWORD_BCRYPT);
    
    // 1. Administrateur
    $stmt1 = $db->prepare("UPDATE agent SET mot_de_passe_hache = ?, actif = 1, is_admin = 1 WHERE email = 'admin@ipnetp.ci' OR matricule = 'ADMIN'");
    $stmt1->execute([$hashAdmin]);
    echo "<p>✅ Compte Administrateur réinitialisé ('admin123').</p>";
    
    // 2. Tous les autres agents de test
    $stmt2 = $db->prepare("UPDATE agent SET mot_de_passe_hache = ?, actif = 1 WHERE email != 'admin@ipnetp.ci'");
    $stmt2->execute([$hashTest]);
    echo "<p>✅ Tous les autres comptes réinitialisés ('test123').</p>";
    
    echo "<h2>Vous pouvez maintenant tester :</h2>";
    echo "<ul>";
    echo "<li><b>Admin :</b> admin@ipnetp.ci / admin123</li>";
    echo "<li><b>RH (Responsable) :</b> a.kouassi@ipnetp.ci / test123</li>";
    echo "<li><b>Finance (Responsable) :</b> s.bamba@ipnetp.ci / test123</li>";
    echo "<li><b>Agent RH :</b> f.diallo@ipnetp.ci / test123</li>";
    echo "</ul>";
    echo "<p><a href='login.php'>Aller à la page de connexion</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}
?>
