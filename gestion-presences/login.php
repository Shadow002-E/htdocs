<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/fonctions.php';

// Si déjà connecté, rediriger
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $result = loginUser($email, $password);
        if ($result['success']) {
            if (!empty($_SESSION['is_admin'])) {
                header('Location: ' . BASE_URL . '/admin/index.php');
            } else {
                header('Location: ' . BASE_URL . '/dashboard.php');
            }
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion – <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
</head>
<body class="login-page">
    <button class="theme-toggle-btn" onclick="toggleTheme()" aria-label="Changer le thème" style="position:fixed;top:20px;right:20px;z-index:1000;background:var(--white);border:1px solid var(--border);color:var(--text-secondary);display:flex;align-items:center;padding:10px;border-radius:50%;box-shadow:var(--shadow-md);transition:all 0.2s;">
        <!-- L'icône sera injectée par main.js -->
    </button>

    <!-- Panneau gauche -->
    <div class="login-left">
        <div class="login-brand">
            <img src="<?= BASE_URL ?>/assets/img/login-ipnetp.png" alt="IPNETP Logo" style="height: 40px; margin-bottom: 8px;">
            <div class="login-brand-text">
                <p>Gestion des Présences</p>
            </div>
        </div>

        <div class="login-illustration">
            <!-- Illustration SVG -->
            <svg viewBox="0 0 400 300" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Bâtiment / bureau -->
                <rect x="60" y="80" width="280" height="200" rx="12" fill="rgba(255,255,255,0.1)"/>
                <rect x="80" y="100" width="240" height="160" rx="8" fill="rgba(255,255,255,0.08)"/>
                <!-- Fenêtres -->
                <rect x="100" y="120" width="50" height="40" rx="4" fill="rgba(255,255,255,0.2)"/>
                <rect x="175" y="120" width="50" height="40" rx="4" fill="rgba(255,255,255,0.2)"/>
                <rect x="250" y="120" width="50" height="40" rx="4" fill="rgba(255,255,255,0.15)"/>
                <rect x="100" y="175" width="50" height="40" rx="4" fill="rgba(255,255,255,0.15)"/>
                <rect x="175" y="175" width="50" height="40" rx="4" fill="rgba(255,255,255,0.2)"/>
                <rect x="250" y="175" width="50" height="40" rx="4" fill="rgba(255,255,255,0.2)"/>
                <!-- Porte -->
                <rect x="170" y="225" width="60" height="55" rx="4" fill="rgba(255,255,255,0.25)"/>
                <!-- Horloge -->
                <circle cx="200" cy="55" r="30" fill="rgba(255,255,255,0.15)" stroke="rgba(255,255,255,0.4)" stroke-width="2"/>
                <line x1="200" y1="35" x2="200" y2="55" stroke="white" stroke-width="2" stroke-linecap="round"/>
                <line x1="200" y1="55" x2="215" y2="62" stroke="white" stroke-width="2" stroke-linecap="round"/>
                <circle cx="200" cy="55" r="3" fill="white"/>
                <!-- Personnes stylisées -->
                <circle cx="130" cy="250" r="12" fill="rgba(255,255,255,0.3)"/>
                <rect x="118" y="265" width="24" height="15" rx="6" fill="rgba(255,255,255,0.25)"/>
                <circle cx="270" cy="250" r="12" fill="rgba(255,255,255,0.3)"/>
                <rect x="258" y="265" width="24" height="15" rx="6" fill="rgba(255,255,255,0.25)"/>
            </svg>
        </div>

        <div class="login-tagline">
            <h2>Gérez les présences<br>en toute simplicité</h2>
            <p>Pointage, congés, absences — tout en un seul endroit</p>
        </div>
    </div>

    <!-- Panneau droit : formulaire -->
    <div class="login-right">
        <div class="login-form-container">
            <div class="login-mobile-logo" style="display: none; justify-content: center; margin-bottom: 24px;">
                <img src="<?= BASE_URL ?>/assets/img/login-ipnetp.png" alt="IPNETP Logo" style="height: 40px;">
            </div>
            <h2 class="login-title">Bon retour !</h2>
            <p class="login-subtitle">Connectez-vous à votre espace personnel</p>

            <?php if ($error): ?>
            <div class="alert alert-error" style="margin: 0 0 20px;">
                <span><?= e($error) ?></span>
                <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label class="form-label" for="email">Adresse email</label>
                    <div class="input-icon-wrapper">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                            <polyline points="22,6 12,13 2,6"/>
                        </svg>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="votre@email.ci"
                            value="<?= e($_POST['email'] ?? '') ?>"
                            required
                            autocomplete="email"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Mot de passe</label>
                    <div class="input-icon-wrapper">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" id="togglePassword" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted);">
                            <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-btn" id="loginBtn">
                    Se connecter
                </button>
            </form>

            <div class="login-footer">
                <p>© <?= date('Y') ?> IPNETP – Institut Pédagogique National de l'Enseignement Technique et Professionnel</p>
            </div>
        </div>
    </div>

    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const pwd = document.getElementById('password');
            pwd.type = pwd.type === 'password' ? 'text' : 'password';
        });

        // Loading state on submit
        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('loginBtn');
            btn.innerHTML = '<span class="spinner"></span> Connexion...';
            btn.disabled = true;
        });
    </script>
</body>
</html>
