<?php
/**
 * IPNETP - Impression de l'Attestation de Stage
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fonctions.php';

requireLogin();
if (!getCurrentAgent()['is_admin']) {
    die("Accès refusé.");
}

$db = getDB();
$mat = $_GET['matricule'] ?? '';
$dateD = $_GET['date_debut'] ?? '';
$dateF = $_GET['date_fin'] ?? '';
$signataire = $_GET['signataire'] ?? 'Le Responsable';
$lieu = $_GET['lieu'] ?? 'Abidjan';

if (!$mat) die("Agent non spécifié.");

$stmt = $db->prepare("SELECT * FROM agent WHERE matricule = ?");
$stmt->execute([$mat]);
$agent = $stmt->fetch();

if (!$agent) die("Agent introuvable.");

$prenomNom = e($agent['prenom'] . ' ' . $agent['nom']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Attestation_<?= e($agent['nom']) ?>_<?= $mat ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #003366;
            --black: #333333;
            --grey: #666666;
            --light-bg: #F5F5F5;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
            color: var(--black);
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Format A4 */
        .page {
            width: 210mm;
            height: 297mm;
            padding: 20mm;
            margin: auto;
            position: relative;
            background: white;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        /* Filigrane (Watermark) */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            opacity: 0.1;
            z-index: 0;
            pointer-events: none;
            width: 70%;
            text-align: center;
        }
        .watermark svg {
            width: 100%;
            height: auto;
            filter: grayscale(1);
        }

        .content {
            position: relative;
            z-index: 10;
        }

        /* Header */
        header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid var(--primary);
            padding-bottom: 15px;
            margin-bottom: 40px;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-logo {
            width: 60px;
            height: 60px;
        }

        .header-right {
            text-align: right;
            font-size: 10pt;
            line-height: 1.4;
            color: var(--primary);
            font-weight: 600;
        }

        /* Titre */
        .doc-title {
            text-align: center;
            margin: 60px 0 40px;
        }
        .doc-title h1 {
            font-size: 24pt;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--primary);
            margin: 0;
            letter-spacing: 2px;
        }
        .title-underline {
            width: 100px;
            height: 3px;
            background: #FFD700; /* Gold accent */
            margin: 10px auto 0;
        }

        /* Corps */
        .doc-body {
            font-size: 12pt;
            line-height: 1.8;
            text-align: justify;
        }

        .highlight {
            font-weight: 600;
            color: var(--primary);
        }

        /* Signature */
        .signature-section {
            margin-top: 80px;
            text-align: right;
            padding-right: 40px;
        }
        .date {
            margin-bottom: 20px;
        }
        .signature-box {
            height: 120px;
            margin-top: 20px;
            position: relative;
        }
        .cachet-sim {
            position: absolute;
            right: 0;
            top: 0;
            width: 100px;
            height: 100px;
            border: 3px double rgba(0, 51, 102, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 8pt;
            opacity: 0.3;
            transform: rotate(-15deg);
        }

        /* Footer */
        footer {
            position: absolute;
            bottom: 20mm;
            left: 20mm;
            right: 20mm;
            text-align: center;
            font-size: 9pt;
            color: var(--grey);
            border-top: 1px solid #eee;
            padding-top: 10px;
        }

        /* QR Code simulation */
        .qr-code {
            position: absolute;
            bottom: 30mm;
            left: 20mm;
            width: 60px;
            height: 60px;
            background: #f0f0f0;
            border: 1px solid #ddd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 6pt;
            color: #ccc;
        }

        @media print {
            .page {
                box-shadow: none;
                margin: 0;
                width: 100%;
                height: 100%;
            }
            .no-print { display: none; }
        }

        .btn-print {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            z-index: 1000;
            font-family: inherit;
            font-weight: 600;
        }
    </style>
</head>
<body>

    <button onclick="window.print()" class="btn-print no-print">Imprimer le PDF</button>

    <div class="page">
        <!-- Filigrane IPNETP -->
        <div class="watermark">
            <svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
                <circle cx="100" cy="100" r="90" fill="none" stroke="currentColor" stroke-width="2"/>
                <text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-size="25" font-weight="bold" fill="currentColor">IPNETP</text>
                <text x="50%" y="65%" dominant-baseline="middle" text-anchor="middle" font-size="6" fill="currentColor">INSTITUT PEDAGOGIQUE NATIONAL</text>
            </svg>
        </div>

        <div class="content">
            <header>
                <div class="header-left">
                    <svg class="header-logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                        <rect width="100" height="100" rx="15" fill="#003366"/>
                        <path d="M30 30h40v40H30z" fill="#FFD700" opacity="0.8"/>
                        <text x="50" y="65" text-anchor="middle" fill="white" font-size="28" font-weight="bold">IP</text>
                    </svg>
                    <div style="font-size: 8pt; color: var(--primary); font-weight: 700;">
                        IPNETP<br>
                        <span style="font-weight: 400; font-size: 7pt;">Abidjan, Côte d'Ivoire</span>
                    </div>
                </div>
                <div class="header-right">
                    RÉPUBLIQUE DE CÔTE D'IVOIRE<br>
                    Union – Discipline – Travail<br><br>
                    Ministère de l'Enseignement Technique<br>
                    et de la Formation Professionnelle
                </div>
            </header>

            <div class="doc-title">
                <h1>Attestation de Stage</h1>
                <div class="title-underline"></div>
            </div>

            <div class="doc-body">
                <p>Je soussigné, <span class="highlight"><?= e($signataire) ?></span>, atteste par la présente que :</p>
                
                <p style="text-align: center; margin: 30px 0;">
                    <span style="font-size: 16pt; font-weight: 700;">M. / Mme <?= $prenomNom ?></span><br>
                    Matricule : <span class="highlight"><?= e($mat) ?></span>
                </p>

                <p>A effectué un stage pratique au sein du service informatique de l'IPNETP, durant la période allant du <span class="highlight"><?= formatDate($dateD) ?></span> au <span class="highlight"><?= formatDate($dateF) ?></span>.</p>

                <p>Au cours de ce stage, d'une durée effective de <span class="highlight"><?= calculerJoursOuvrables($dateD, $dateF) ?> jours</span>, le stagiaire a participé activement aux projets de <span class="highlight">Conception et Développement de l'Application de Gestion des Présences</span>.</p>

                <p>M. / Mme <?= e($agent['nom']) ?> a fait preuve de <span class="highlight">sérieux</span>, de <span class="highlight">compétence</span> et d'une <span class="highlight">excellente capacité d'adaptation</span> tout au long de sa mission. Ses contributions techniques ont été particulièrement appréciées par l'équipe d'encadrement.</p>

                <p>En foi de quoi, la présente attestation lui est délivrée pour servir et valoir ce que de droit.</p>
            </div>

            <div class="signature-section">
                <div class="date">Fait à <?= e($lieu) ?>, le <?= date('d/m/Y') ?></div>
                <div class="signataire-title">Le Responsable Signataire</div>
                <div class="signature-box">
                    <div style="font-size: 9pt; color: #ccc; border-bottom: 1px dashed #eee; width: 200px; margin-left: auto; padding-bottom: 5px;">
                        Signature & Cachet
                    </div>
                    <div class="cachet-sim">IPNETP<br>OFFICIEL</div>
                </div>
                <div class="signataire-name" style="font-weight: 700; margin-top: -30px;"><?= e($signataire) ?></div>
            </div>

            <div class="qr-code">
                QR CODE<br>VERIFICATION
            </div>

            <footer>
                IPNETP – Institut Pédagogique National de l'Enseignement Technique et Professionnel<br>
                Abidjan - 01 BP 1234 Abidjan 01 – Tél : +225 27 22 48 36 00 – www.ipnetp.ci
            </footer>
        </div>
    </div>

</body>
</html>
