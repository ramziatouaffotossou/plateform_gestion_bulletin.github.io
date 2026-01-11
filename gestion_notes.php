<?php
$conn = mysqli_connect("localhost", "root", "", "gestion_notes");
if (!$conn) {
    die("Erreur de connexion : " . mysqli_connect_error());
}

$edit_note = null;

// Suppression
if (isset($_POST['delete_selected']) && !empty($_POST['delete_ids'])) { 
    foreach ($_POST['delete_ids'] as $id) {
        $stmt = mysqli_prepare($conn, "DELETE FROM gestion_notes WHERE id=?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt); 
    }
    header("Location: gestion_notes.php");
    exit;
}

// Ajout ou modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_form'])) {
    $etudiant_id = $_POST['etudiant_id'];
    $matiere_id = $_POST['matiere_id'];
    $note = $_POST['note']; // Correction: 'nite' -> 'note'

    if (!empty($_POST['id'])) {
        $id = $_POST['id'];
        $stmt = mysqli_prepare($conn, "UPDATE gestion_notes SET etudiant_id=?, matiere_id=?, note=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "iidi", $etudiant_id, $matiere_id, $note, $id);
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO gestion_notes (etudiant_id, matiere_id, note) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iid", $etudiant_id, $matiere_id, $note);
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: gestion_notes.php");
    exit;
}

// Modification
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM gestion_notes WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_note = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

// Liste des étudiants et matières
$etudiants = mysqli_query($conn, "SELECT id, nom, prenom FROM etudiants");
$matieres = mysqli_query($conn, "SELECT id, nom FROM matieres");

// Récupération des données regroupées par étudiant
$query_etudiants = "SELECT id, nom, prenom FROM etudiants ORDER BY nom, prenom";
$res_etudiants = mysqli_query($conn, $query_etudiants);

// Récupération de toutes les matières pour les en-têtes
$query_matieres = "SELECT id, nom FROM matieres ORDER BY nom";
$res_matieres = mysqli_query($conn, $query_matieres);
$all_matieres = [];
while ($matiere = mysqli_fetch_assoc($res_matieres)) {
    $all_matieres[$matiere['id']] = $matiere;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Notes</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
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
                return confirm("Voulez-vous vraiment supprimer les notes sélectionnées ?");
            }
        }
        
        function switchView(viewId) {
            const views = document.querySelectorAll('.view');
            views.forEach(view => {
                view.style.display = 'none';
            });
            document.getElementById(viewId).style.display = 'block';
            
            const tabs = document.querySelectorAll('.tab');
            tabs.forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelector(`[data-target="${viewId}"]`).classList.add('active');
        }
        
        window.onload = function() {
            // Activer la première vue par défaut
            switchView('regroupedView');
        }
    </script>
</head>
<body>
    <header class="main-header">
        <?php
            include("haut.php");  
        ?>
    </header>
<div class="container">
    <h1>Gestion des Notes</h1>

    <div class="card">
        <h2><?= $edit_note ? "Modifier une note" : "Ajouter une note" ?></h2>
        <form method="post">
            <select name="etudiant_id" required>
                <option value="">-- Sélectionner un étudiant --</option>
                <?php 
                // Reset pointer to beginning
                mysqli_data_seek($etudiants, 0);
                while ($e = mysqli_fetch_assoc($etudiants)) : 
                ?>
                    <option value="<?= $e['id'] ?>" <?= ($edit_note && $edit_note['etudiant_id'] == $e['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($e['nom'] . ' ' . $e['prenom']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <select name="matiere_id" required>
                <option value="">-- Sélectionner une matière --</option>
                <?php 
                // Reset pointer to beginning
                mysqli_data_seek($matieres, 0);
                while ($m = mysqli_fetch_assoc($matieres)) : 
                ?>
                    <option value="<?= $m['id'] ?>" <?= ($edit_note && $edit_note['matiere_id'] == $m['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($m['nom']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <input type="number" step="0.01" name="note" placeholder="Note" required value="<?= $edit_note['note'] ?? $edit_note['note'] ?? '' ?>">
            <?php if ($edit_note): ?>
                <input type="hidden" name="id" value="<?= $edit_note['id'] ?>">
            <?php endif; ?>
            <button type="submit" name="submit_form" class="valider"><?= $edit_note ? "Modifier" : "Ajouter" ?></button>
        </form>
    </div>

    <div class="tabs">
        <button class="tab active" data-target="regroupedView" onclick="switchView('regroupedView')">Vue par étudiant</button>
        <button class="tab" data-target="classicView" onclick="switchView('classicView')">Vue classique</button>
    </div>

    <form method="post" id="formSuppression" action="gestion_notes.php">
        <!-- Vue regroupée par étudiant -->
        <div id="regroupedView" class="view card">
            <h2>Notes par étudiant</h2>
            <div class="table-wrapper">
                <table>
                    <tr>
                        <th class="etudiant-column">Étudiant</th>
                        <?php 
                        // Reset pointer to beginning of matieres
                        mysqli_data_seek($matieres, 0);
                        while ($m = mysqli_fetch_assoc($matieres)) : 
                        ?>
                            <th><?= htmlspecialchars($m['nom']) ?></th>
                        <?php endwhile; ?>
                    </tr>
                    
                    <?php while ($etudiant = mysqli_fetch_assoc($res_etudiants)): ?>
                        <tr>
                            <td class="etudiant-column">
                                <?= htmlspecialchars($etudiant['nom'] . ' ' . $etudiant['prenom']) ?>
                            </td>
                            
                            <?php
                            // Récupérer toutes les notes de cet étudiant
                            $query_notes = "
                                SELECT gestion_notes.id, gestion_notes.matiere_id, gestion_notes.note, matieres.nom AS matiere_nom
                                FROM gestion_notes 
                                JOIN matieres ON gestion_notes.matiere_id = matieres.id
                                WHERE gestion_notes.etudiant_id = ?";
                            $stmt = mysqli_prepare($conn, $query_notes);
                            mysqli_stmt_bind_param($stmt, "i", $etudiant['id']);
                            mysqli_stmt_execute($stmt);
                            $res_notes = mysqli_stmt_get_result($stmt);
                            
                            $notes_by_matiere = [];
                            while ($note = mysqli_fetch_assoc($res_notes)) {
                                $notes_by_matiere[$note['matiere_id']] = $note;
                            }
                            
                            // Afficher une cellule pour chaque matière
                            mysqli_data_seek($matieres, 0);
                            while ($matiere = mysqli_fetch_assoc($matieres)):
                                $has_note = isset($notes_by_matiere[$matiere['id']]);
                                $note_data = $has_note ? $notes_by_matiere[$matiere['id']] : null;
                                $note_value = $has_note ? $note_data['note'] : null;
                                
                                // Définir la classe de couleur en fonction de la note
                                $note_class = '';
                                if ($has_note) {
                                    if ($note_value >= 14) {
                                        $note_class = 'good-note';
                                    } elseif ($note_value >= 10) {
                                        $note_class = 'average-note';
                                    } else {
                                        $note_class = 'bad-note';
                                    }
                                }
                            ?>
                                <td class="note-cell">
                                    <?php if ($has_note): ?>
                                        <div class="note-content">
                                            <span class="note-value <?= $note_class ?>"><?= $note_value ?></span>
                                            <a href="?edit=<?= $note_data['id'] ?>" class="edit-icon">✎</a>
                                            <input type="checkbox" name="delete_ids[]" value="<?= $note_data['id'] ?>" class="col-supp" style="display: none;">
                                        </div>
                                    <?php else: ?>
                                        <span class="note-absent">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php endwhile; ?>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
            <div class="table-actions">
                <button type="submit" name="delete_selected" class="supprimer" id="boutonSuppression" onclick="return confirmerOuAfficher();">Supprimer</button>
            </div>
        </div>
        
        <!-- Vue classique -->
        <div id="classicView" class="view card" style="display:none;">
            <h2>Liste des Notes</h2>
            <table>
                <tr>
                    <th class="col-supp" style="display:none;">Choix</th>
                    <th>Étudiant</th>
                    <th>Matière</th>
                    <th>Note</th>
                </tr>
                <?php
                $query = "
                    SELECT gestion_notes.id, gestion_notes.note, etudiants.nom, etudiants.prenom, matieres.nom AS matiere 
                    FROM gestion_notes
                    JOIN etudiants ON gestion_notes.etudiant_id = etudiants.id
                    JOIN matieres ON gestion_notes.matiere_id = matieres.id
                    ORDER BY etudiants.nom, etudiants.prenom, matieres.nom ASC";
                $res = mysqli_query($conn, $query);
                while ($row = mysqli_fetch_assoc($res)):
                    $note_value = $row['note'] ?? 0;
                    
                    // Définir la classe de couleur en fonction de la note
                    if ($note_value >= 14) {
                        $note_class = 'good-note';
                    } elseif ($note_value >= 10) {
                        $note_class = 'average-note';
                    } else {
                        $note_class = 'bad-note';
                    }
                ?>
                <tr>
                    <td class="col-supp" style="display:none;">
                        <input type="checkbox" name="delete_ids[]" value="<?= $row['id'] ?>">
                    </td>
                    <td><a href="?edit=<?= $row['id'] ?>" class="name-link"><?= htmlspecialchars($row['nom'] . ' ' . $row['prenom']) ?></a></td>
                    <td><?= htmlspecialchars($row['matiere']) ?></td>
                    <td><span class="<?= $note_class ?>"><?= $note_value ?></span></td>
                </tr>
                <?php endwhile; ?>
            </table>
            <div class="table-actions">
                <button type="submit" name="delete_selected" class="supprimer" id="boutonSuppression" onclick="return confirmerOuAfficher();">Supprimer</button>
            </div>
        </div>
    </form>
</div>
</body>
<footer>
    <?php include("bas.php"); ?>
</footer>
</html>