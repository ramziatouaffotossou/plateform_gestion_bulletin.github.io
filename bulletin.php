<?php
require('phpqrcode/qrlib.php');

// Connexion à la base de données
$conn = mysqli_connect("localhost", "root", "", "gestion_notes");

$etudiant_id = $_GET['id'];
$etudiant = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM etudiants WHERE id='$etudiant_id'"));

if (!$etudiant) {
    die("Étudiant introuvable.");
}

// Récupération des notes
$notes = mysqli_query($conn, "
    SELECT matieres.nom, matieres.coefficient, gestion_notes.note
    FROM matieres
    LEFT JOIN gestion_notes 
        ON gestion_notes.matiere_id = matieres.id 
        AND gestion_notes.etudiant_id = '$etudiant_id'
");


$total_coef = 0;
$total_note_coef = 0;
$total_credits = 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bulletin de Notes</title>
    <style>
        body {
            font-family: "Segoe UI", sans-serif;
            margin: 40px 100px;
            background-color: #fff;
            color: #000;
            border: 1px solid rgb(12 23 45);
            
            padding: 40px;
        }

        h2.title {
             background-color: #4d84e2;
            color: white;
            text-align: center;
            padding: 15px;
            border-radius: 5px;
            font-size: 22px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-top: 20px;
        }

        .info-gauche p, .info-droite {
            margin: 6px 0;
        }

        .info-gauche span.label {
            font-weight: bold;
            width: 130px;
            display: inline-block;
        }

        .info-droite {
            font-weight: bold;
            text-align: right;
        }

        .info-etudiant {
            margin-top: 20px;
        }

        .table-bulletin {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
        }

        .table-bulletin th, .table-bulletin td {
            border: 1px solid #000;
            padding: 10px;
            text-align: center;
        }

        .table-bulletin th {
            background-color: #f2f2f2;
        }

        .table-bulletin tfoot td {
            font-weight: bold;
            background-color: #ecf0f1;
        }

        .qr-section {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
        }

        .qr-section img {
            height: 140px;
        }

        .resultats {
            text-align: right;
            font-size: 16px;
        }

        .resultats span {
            font-weight: bold;
        }

        .actions {
            margin-top: 40px;
            display: flex;
            gap: 20px;
        }

        .actions a button {
            padding: 10px 20px;
            background-color: #4d84e2;
            color: white;
            font-weight: bold;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .student-name{
            text-align: center;
        }

        .actions a button:hover {
            background-color: #2980b9;
        }
        .logo{
            margin-top: -4%;
            width: 200px;
            height: 150px;
        }
    </style>
</head>
<body class="bulletin">
    <img class="logo" src="image/logos.jpg" alt="">

   <h2 class="title">RELEVÉ DE NOTES - SEMESTRE 1</h2>
<h1 class="student-name"><?= strtoupper($etudiant['nom'] . ' ' . $etudiant['prenom']) ?></h1>


    <div class="header">
        <div class="info-gauche">
            <p><span class="label">Matricule :</span> <?= $etudiant['matricule'] ?></p>
            <p><span class="label">DOMAINE :</span> Sciences et Technologies</p>
            <p><span class="label">MENTION :</span> Sciences de l’information et de la Communication</p>
            <p><span class="label">SPECIALITE :</span> Licence 1 / Tronc commun</p>
        </div>
        <div class="info-droite">
            Année : 2024-2025<br>
            SEMESTRE : 1
        </div>
    </div>

    <table class="table-bulletin">
        <thead>
            <tr>
                <th>Matière</th>
                <th>Note</th>
                <th>Coef</th>
                <th>Validation</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($n = mysqli_fetch_assoc($notes)) :
    $note = is_null($n['note']) ? '-' : $n['note'];
    $valid = is_null($n['note']) ? '-' : (($n['note'] >= 10) ? "Validé" : "Non Validé");
    $credit = (!is_null($n['note']) && $n['note'] >= 10) ? $n['coefficient'] : 0;

    if (!is_null($n['note'])) {
        $total_coef += $n['coefficient'];
        $total_note_coef += $n['note'] * $n['coefficient'];
        $total_credits += $credit;
    }
?>
    <tr>
        <td><?= $n['nom'] ?></td>
        <td><?= $note ?></td>
        <td><?= $n['coefficient'] ?></td>
        <td><?= $valid ?></td>
    </tr>
<?php endwhile; ?>

        </tbody>
        <tfoot>
            <tr>
                
            </tr>
        </tfoot>
    </table>

    <?php
    $moyenne = $total_coef > 0 ? $total_note_coef / $total_coef : 0;
    $statut = ($total_credits == 30) ? "Semestre validé" : "Semestre non validé";

    $dataQR = "Matricule: {$etudiant['matricule']}\nNom: {$etudiant['nom']} {$etudiant['prenom']}\nCrédits: $total_credits\nStatut: $statut";
    $qrFile = "qr_{$etudiant['matricule']}.png";
    QRcode::png($dataQR, $qrFile);
    ?>

    <div class="qr-section">
        <div class="resultats">
            <p><span>Total Crédits :</span> <?= $total_credits ?>/30</p>
            <p><span>Moyenne du semestre 1 :</span> <?= round($moyenne, 2) ?></p>
            <p><span>Décision du jury :</span> <?= $statut ?></p>
        </div>
        <div>
            <img src="<?= $qrFile ?>" alt="QR Code">
        </div>
    </div>

    <div class="actions">
        <a href="index.php"><button>← Retour à l’accueil</button></a>
        <a href="telecharger_pdf.php?matricule=<?= urlencode($etudiant['matricule']) ?>"><button>Télécharger en PDF</button></a>
    </div>


</body>
</html>
