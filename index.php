<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - Gestion des Bulletins L1 IRT</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Ajout d'icônes pour améliorer l'UI -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

</head>
<body>

<header class="main-header">
    <?php include("haut.php"); ?>
</header>

<section class="hero-section">
    <div class="hero-content">
        <h1>Gestion des Bulletins L1 IRT</h1>
        <p>Une plateforme moderne et intuitive pour la gestion efficace des informations académiques des étudiants, des notes, et la génération de bulletins sécurisés.</p>
        <a href="gestion_etudiants.php" class="cta-button">Commencer maintenant</a>
    </div>
</section>

<div class="container">

    <h2 class="section-title">Fonctionnalités principales</h2>
    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-user-graduate"></i></div>
            <h3>Gestion des étudiants</h3>
            <p>Plateforme centralisée pour ajouter, modifier ou supprimer les informations des étudiants avec un tableau récapitulatif de la liste des étudiants stockés.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-bullhorn"></i></div>
            <h3>Gestion des matières</h3>
            <p>Pour ajouter, modifier et supprimer une matière, elle prend le nom et le coefficient de la metière. Visualisation de toutes les données dans un tableau bien stucturé.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-chart-line"></i></div>
            <h3>Gestion des notes</h3>
            <p>Système intelligent d'enregistrement des performances académiques d'un étudiant avec la possibilité d'ajouter, modifier, supprimer une note donnée.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-file-alt"></i></div>
            <h3>Génération de bulletins</h3>
            <p>Création de bulletins personnalisés avec mise en page professionnelle, inclusions de graphiques de performance récapitulant tout le semestre d'un étudiant.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-qrcode"></i></div>
            <h3>Présence d'un QR Code</h3>
            <p>Système de vérification prsent sur le bulletin permettant d'avoir un aperçu bref de tous le contenu essentiel du bulletin.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
            <h3>Sécurité des données</h3>
            <p>Protection des données personnelles et académiques évitant les injesctions MySql et utilisant que du code en php procédural.</p>
        </div>
    </div>

    <div class="wave-divider">
        <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
            <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z" class="shape-fill"></path>
        </svg>
    </div>
<br>
    <h2 class="section-title">Notre équipe</h2>
    <div class="team-grid">
        <div class="member">
            <div class="member-image">
                <img src="image/Amos.jpeg" alt="Photo Amos HOUAGBEME">
            </div>
            <div class="member-info">
                <h3>Amos HOUAGBEME</h3>
                <p>Développement PHP / Intégration</p>
            </div>
        </div>
        <div class="member">
            <div class="member-image">
                <img src="image/Sabin.jpeg" alt="Photo membre 2">
            </div>
            <div class="member-info">
                <h3>Nom Prénom</h3>
                <p>Base de Données / Back-End</p>
            </div>
        </div>
        <div class="member">
            <div class="member-image">
                <img src="image/Minane.jpeg" alt="Photo membre 3">
            </div>
            <div class="member-info">
                <h3>Nom Prénom</h3>
                <p>Front-End / UI Design</p>
            </div>
        </div>
        <div class="member">
            <div class="member-image">
                <img src="image/Minane.jpeg" alt="Photo membre 4">
            </div>
            <div class="member-info">
                <h3>AFFO TOSSOU Ramziath</h3>
                <p>Sécurité / Validation QR Code</p>
            </div>
        </div>
        
    </div>
</div>

<footer>
    <?php include("bas.php"); ?>
</footer>

</body>
</html>