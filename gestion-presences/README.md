# IPNETP - Gestion des Présences

Une application web complète pour la gestion des présences, absences et congés du personnel administratif de l'IPNETP.

## 🚀 Installation & Configuration

### Prérequis

- Serveur web (Apache/Nginx)
- PHP 8.0 ou supérieur
- MySQL/MariaDB

### Étapes d'installation (XAMPP)

1.  **Copier le projet** : Placez le dossier `gestion-presences` dans `C:\xampp\htdocs\`.
2.  **Base de données** :
    - Ouvrez PHPMyAdmin (`http://localhost/phpmyadmin`).
    - Créez une nouvelle base de données nommée `gestion_presences` (utf8mb4_general_ci).
    - Importez le fichier `sql/schema.sql`.
    - Importez le fichier `sql/seed_test.sql` pour avoir des données de test.
3.  **Configuration** :
    - Le fichier `includes/config.php` est pré-configuré pour un environnement local standard (`root` sans mot de passe). Modifiez-le si nécessaire.

## 🔑 Identifiants de Connexion (Données de test)

| Rôle             | Email                   | Mot de passe | Description                                       |
| :--------------- | :---------------------- | :----------- | :------------------------------------------------ |
| **Admin**        | `admin@ipnetp.ci`       | `admin123`   | Accès complet au module d'administration.         |
| **Responsable**  | `responsable@ipnetp.ci` | `test123`    | Agent avec droits de validation pour son service. |
| **Agent RH**     | `agent1@ipnetp.ci`      | `test123`    | Agent standard du service RH.                     |
| **Agent Compta** | `agent2@ipnetp.ci`      | `test123`    | Agent standard du service Comptabilité.           |
| **Agent Info**   | `agent3@ipnetp.ci`      | `test123`    | Agent standard du service Informatique.           |

## 📂 Structure du Projet

```
gestion-presences/
├── admin/              # Module d'administration
│   ├── includes/       # Composants admin (header, auth)
│   ├── agents.php      # Gestion des agents (CRUD + AJAX)
│   ├── services.php    # Gestion des services
│   ├── types_*.php     # Gestion des types de congés/absences
│   └── index.php       # Dashboard admin
├── assets/
│   ├── css/            # Styles (style.css, admin.css)
│   ├── js/             # Scripts (main.js, admin.js)
│   └── uploads/        # Justificatifs d'absence (sécurisés)
├── includes/           # Cœur backend (DB, auth, fonctions)
├── sql/                # Scripts SQL (schema, seed)
├── index.php           # Point d'entrée (redirection)
├── login.php           # Page de connexion
├── dashboard.php       # Tableau de bord Agent/Responsable
├── pointage.php        # Interface de pointage
├── demande_*.php       # Formulaires (congés, absences)
├── validation.php      # Interface de validation (Responsable)
├── historique.php      # Historique personnel
└── profil.php          # Gestion profil et mot de passe
```

## 🛠 Fonctionnalités Clés

- **Authentification** : Gestion des sessions sécurisées, hashage des mots de passe (bcrypt).
- **Rôles** : Distinction entre Agent, Responsable de service, et Administrateur système.
- **Pointage** : Détection automatique E/S, interface simplifiée.
- **Congés** : Calcul automatique jours ouvrables (JS + PHP), contrôle du solde, validation par le responsable.
- **Absences** : Upload sécurisé de justificatifs (validation type MIME), workflow de validation.
- **Administration** : Gestion complète des données de référence, activation/désactivation de comptes en temps réel.

## 🎨 Design System

Inspiré des concepts modernes (Donezo/Diprella) :

- Palette : Bleu IPNETP (`#1565C0`), Blanc, Gris clair.
- Interface épurée, responsive et mobile-first.
- Feedback utilisateur immédiat (Toasts, Modales).
