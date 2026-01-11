<?php
// Connexion à la base de données
$conn = mysqli_connect("localhost", "root", "", "gestion_notes");
if (!$conn) {
    die("Erreur de connexion : " . mysqli_connect_error());
}

session_start();

// Gestion de l'ajout, modification et suppression de matières
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['submit_form'])) {
        $nom = $_POST['nom'];
        $coefficient = $_POST['coefficient'];

        // Si ID existe, c'est une mise à jour, sinon c'est une insertion
        if (!empty($_POST['id'])) {
            $id = $_POST['id'];
            $stmt = mysqli_prepare($conn, "UPDATE matieres SET nom=?, coefficient=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "sii", $nom, $coefficient, $id);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO matieres (nom, coefficient) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "si", $nom, $coefficient);
        }

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Message de succès
        $_SESSION['message'] = "Matière ajoutée/modifiée avec succès!";
        header("Location: gestion_matieres.php");
        exit;
    }

    // Suppression des matières sélectionnées
    if (isset($_POST['delete_selected']) && !empty($_POST['delete_ids'])) {
        foreach ($_POST['delete_ids'] as $id) {
            $stmt = mysqli_prepare($conn, "DELETE FROM matieres WHERE id=?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        $_SESSION['message'] = "Matière(s) supprimée(s) avec succès!";
        header("Location: gestion_matieres.php");
        exit;
    }
}

// Édition d'une matière
$edit_matiere = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM matieres WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_matiere = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Matières</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        window.onload = function() {
            const message = document.querySelector('.message');
            if (message) {
                setTimeout(function() {
                    message.style.display = 'none'; // Masque le message après 5 secondes
                }, 5000); // 5000 ms = 5 secondes
            }
        };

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
<header class="main-header">
    <?php include("haut.php") ?>
</header>

<div class="container">
    <h1>Gestion des Matières</h1>

    <!-- Affichage du message de succès ou d'erreur -->
    <?php if (isset($_SESSION['message'])): ?>
        <div class="message <?= strpos($_SESSION['message'], 'erreur') !== false ? 'error' : '' ?>">
            <?= $_SESSION['message']; ?>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <!-- Formulaire d'ajout ou modification de matière -->
    <div class="card">
        <h2><?= $edit_matiere ? "Modifier une matière" : "Ajouter une matière" ?></h2>
        <form method="post">
            <div class="form-group">
                <label for="nom">Nom de la matière</label>
                <input type="text" name="nom" required value="<?= $edit_matiere['nom'] ?? '' ?>">
            </div>
            
            <div class="form-group">
                <label for="coefficient">Coefficient</label>
                <input type="number" name="coefficient" required value="<?= $edit_matiere['coefficient'] ?? '' ?>">
            </div>
            <?php if ($edit_matiere): ?>
                <input type="hidden" name="id" value="<?= $edit_matiere['id'] ?>">
            <?php endif; ?>
            <button type="submit" name="submit_form" class="valider"><?= $edit_matiere ? "Modifier" : "Ajouter" ?></button>
        </form>
    </div>

    <!-- Liste des matières -->
    <form method="post" id="formSuppression" action="gestion_matieres.php">
        <div class="card">
            <h2>Liste des Matières</h2>
            <table>
                <tr>
                    <th class="col-supp" style="display:none;">Choix</th>
                    <th>Nom</th>
                    <th>Coefficient</th>
                </tr>
                <?php
                $res = mysqli_query($conn, "SELECT * FROM matieres ORDER BY id ASC");
                while ($row = mysqli_fetch_assoc($res)):
                ?>
                <tr>
                    <td class="col-supp" style="display:none;">
                        <input type="checkbox" name="delete_ids[]" value="<?= $row['id'] ?>">
                    </td>
                    <td><a href="?edit=<?= $row['id'] ?>" class="name-link"><?= htmlspecialchars($row['nom']) ?></a></td>
                    <td><?= $row['coefficient'] ?></td>
                </tr>
                <?php endwhile; ?>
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