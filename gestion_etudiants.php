<?php
/**
 * Gestion des étudiants - Système de gestion des notes
 * 
 * Ce fichier permet d'ajouter, modifier, supprimer et lister les étudiants.
 * Il inclut également la vérification d'unicité du matricule.
 * 
 * @version 1.1
 */

// Établissement de la connexion à la base de données
$conn = mysqli_connect("localhost", "root", "", "gestion_notes");
if (!$conn) {
    die("Erreur de connexion : " . mysqli_connect_error());
}

// Variable pour stocker les données de l'étudiant en cours d'édition
$edit_etudiant = null;

// Variable pour stocker les messages d'erreur
$error_message = "";

/**
 * Traitement de la suppression multiple d'étudiants
 * Cette fonctionnalité permet de supprimer plusieurs étudiants en une seule action
 */
if (isset($_POST['delete_selected']) && !empty($_POST['delete_ids'])) {
    foreach ($_POST['delete_ids'] as $id) {
        // Validation que l'ID est bien un entier
        if (filter_var($id, FILTER_VALIDATE_INT)) {
            $stmt = mysqli_prepare($conn, "DELETE FROM etudiants WHERE id=?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    header("Location: gestion_etudiants.php");
    exit;
}

/**
 * Fonction pour nettoyer les entrées utilisateur
 * Élimine les espaces, les antislashs et échappe les caractères HTML spéciaux
 * 
 * @param string $data La donnée à nettoyer
 * @return string La donnée nettoyée
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Fonction pour vérifier l'unicité du matricule
 * 
 * @param string $matricule Le matricule à vérifier
 * @param int $id_exclus ID de l'étudiant à exclure de la vérification (en cas de modification)
 * @return bool True si le matricule est unique, False sinon
 */
function isMatriculeUnique($conn, $matricule, $id_exclus = null) {
    // Préparation de la requête pour vérifier l'unicité du matricule
    if ($id_exclus) {
        // Si on modifie un étudiant, on exclut son ID de la vérification
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS count FROM etudiants WHERE matricule = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $matricule, $id_exclus);
    } else {
        // Pour un nouvel étudiant, on vérifie que le matricule n'existe pas déjà
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS count FROM etudiants WHERE matricule = ?");
        mysqli_stmt_bind_param($stmt, "s", $matricule);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    // Si le compte est 0, le matricule est unique
    return ($row['count'] == 0);
}

/**
 * Traitement du formulaire d'ajout/modification d'étudiant
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_form'])) {
    // Récupération et nettoyage des données du formulaire
    $matricule = sanitizeInput($_POST['matricule']);
    $nom = sanitizeInput($_POST['nom']);
    $prenom = sanitizeInput($_POST['prenom']);
    $filiere = sanitizeInput($_POST['filiere']);
    $classe = sanitizeInput($_POST['classe']);
    
    // Détermination de l'opération: ajout ou modification
    if (!empty($_POST['id'])) {
        // Cas de modification d'un étudiant existant
        $id = $_POST['id'];
        
        // Vérification de l'unicité du matricule (en excluant l'étudiant en cours)
        if (isMatriculeUnique($conn, $matricule, $id)) {
            $stmt = mysqli_prepare($conn, "UPDATE etudiants SET matricule=?, nom=?, prenom=?, filiere=?, classe=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "sssssi", $matricule, $nom, $prenom, $filiere, $classe, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header("Location: gestion_etudiants.php");
            exit;
        } else {
            $error_message = "Le matricule est déjà utilisé par un autre étudiant";
            // On récupère à nouveau les données de l'étudiant pour le formulaire
            $edit_etudiant = [
                'id' => $id,
                'matricule' => $matricule,
                'nom' => $nom,
                'prenom' => $prenom,
                'filiere' => $filiere,
                'classe' => $classe
            ];
        }
    } else {
        // Cas d'ajout d'un nouvel étudiant
        if (isMatriculeUnique($conn, $matricule)) {
            $stmt = mysqli_prepare($conn, "INSERT INTO etudiants (matricule, nom, prenom, filiere, classe) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssss", $matricule, $nom, $prenom, $filiere, $classe);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header("Location: gestion_etudiants.php");
            exit;
        } else {
            $error_message = "Le matricule existe déjà dans la base de données";
            // On conserve les données saisies pour éviter de tout ressaisir
            $edit_etudiant = [
                'matricule' => $matricule,
                'nom' => $nom,
                'prenom' => $prenom,
                'filiere' => $filiere,
                'classe' => $classe
            ];
        }
    }
}

/**
 * Récupération des données d'un étudiant pour édition
 */
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM etudiants WHERE id=?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $edit_etudiant = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }
}
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Étudiants</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">

    <script>
        /**
         * Gestion du mode de suppression des étudiants
         * Alterne entre l'affichage des cases à cocher et la confirmation de suppression
         */
        let suppressionActive = false;
        function confirmerOuAfficher() {
            const colonnes = document.querySelectorAll('.col-supp');
            const bouton = document.getElementById('boutonSuppression');
            if (!suppressionActive) {
                colonnes.forEach(c => c.style.display = 'table-cell');
                bouton.innerText = "Confirmer la suppression";
                bouton.style.backgroundColor = "#f39c12";
                suppressionActive = true;
                return false;
            } else {
                return confirm("Voulez-vous vraiment supprimer les étudiants sélectionnés ?");
            }
        }
    </script>
</head>
<body>
    <!-- En-tête de la page -->
    <header class="main-header">
    <?php include("haut.php"); ?>
    </header>
<div class="container">
    <h1>Gestion des Étudiants</h1>
    
    <?php if (!empty($error_message)): ?>
    <!-- Affichage des messages d'erreur -->
    <div class="error-message">
        <?= htmlspecialchars($error_message) ?>
    </div>
    <?php endif; ?>
    
    <!-- Formulaire d'ajout/modification d'un étudiant -->
    <div class="card">
        <h2><?= $edit_etudiant ? "Modifier un étudiant" : "Ajouter un étudiant" ?></h2>
        <form method="post">
            <div class="form-group">
                <label for="matricule">Matricule</label>
                <input type="text" id="matricule" name="matricule" required value="<?= $edit_etudiant['matricule'] ?? '' ?>">
            </div>
            
            <div class="form-group">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" required value="<?= $edit_etudiant['nom'] ?? '' ?>">
            </div>
            
            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" required value="<?= $edit_etudiant['prenom'] ?? '' ?>">
            </div>
            
            <div class="form-group">
                <label for="filiere">Filière</label>
                <input type="text" id="filiere" name="filiere" required value="<?= $edit_etudiant['filiere'] ?? '' ?>">
            </div>
            
            <div class="form-group">
                <label for="classe">Classe</label>
                <input type="text" id="classe" name="classe" required value="<?= $edit_etudiant['classe'] ?? '' ?>">
            </div>
            
            <?php if ($edit_etudiant && isset($edit_etudiant['id'])): ?>
                <input type="hidden" name="id" value="<?= $edit_etudiant['id'] ?>">
            <?php endif; ?>
            
            <button type="submit" name="submit_form" class="valider"><?= $edit_etudiant ? "Modifier" : "Ajouter" ?></button>
        </form>
    </div>

    <!-- Formulaire de gestion et affichage de la liste des étudiants -->
    <form method="post" id="formSuppression" action="gestion_etudiants.php">
        <div class="card">
            <h2>Liste des Étudiants</h2>
            <table>
                <tr>
                    <th class="col-supp" style="display:none;">Choix</th>
                    <th>Matricule</th>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Filière</th>
                    <th>Classe</th>
                </tr>
                <?php
                // Récupération et affichage de tous les étudiants
                $stmt = mysqli_prepare($conn, "SELECT * FROM etudiants ORDER BY nom ASC");
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($res)):
                ?>
                <tr>
                    <td class="col-supp" style="display:none;">
                        <input type="checkbox" name="delete_ids[]" value="<?= (int)$row['id'] ?>">
                    </td>
                    <td>
                        <!-- Lien vers le bulletin de l'étudiant -->
                        <a href="bulletin.php?id=<?= $row['id'] ?>" class="name-link">
                            <?= htmlspecialchars($row['matricule']) ?>
                        </a>
                    </td>
                    <!-- Lien pour éditer l'étudiant -->
                    <td><a href="?edit=<?= $row['id'] ?>" class="name-link"><?= htmlspecialchars($row['nom']) ?></a></td>
                    <td><?= htmlspecialchars($row['prenom']) ?></td>
                    <td><?= htmlspecialchars($row['filiere']) ?></td>
                    <td><?= htmlspecialchars($row['classe']) ?></td>
                </tr>
                <?php endwhile; 
                mysqli_stmt_close($stmt);
                ?>
            </table>
            <div class="table-actions">
                <button type="submit" name="delete_selected" class="supprimer" id="boutonSuppression" onclick="return confirmerOuAfficher();">Supprimer</button>
            </div>
        </div>
    </form>
</div>
<footer>
    <?php include("bas.php"); ?>
</footer>
</body>
</html>
<?php
// Fermeture de la connexion à la base de données
mysqli_close($conn);
?>