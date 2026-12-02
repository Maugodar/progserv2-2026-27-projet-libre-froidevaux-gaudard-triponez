<?php

setcookie(
    'language',
    'fr',
    time() + (30 * 24 * 60 * 60),
    "/"
);

if (isset($_COOKIE['language'])) {
    $language = $_COOKIE['language'];
    echo "La langue préférée est : " .
        htmlspecialchars($language);
} else {
    echo "Aucune langue préférée définie.";
}

const DATABASE_CONFIGURATION_FILE = __DIR__ . '/../config/database.ini';

$config = parse_ini_file(DATABASE_CONFIGURATION_FILE, true);

if (!$config) {
    throw new Exception("Erreur lors de la lecture du fichier de configuration : " . DATABASE_CONFIGURATION_FILE);
}

$host = $config['host'];
$port = $config['port'];
$database = $config['database'];
$username = $config['username'];
$password = $config['password'];


$pdo = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $username, $password);

$sql = "SELECT nom_commun FROM Especes";

$stmt = $pdo->prepare($sql);

$stmt->execute();

$results = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Espace Marin</title>
</head>

<body>
    <h1>Page d'accueil</h1>

    <p>Bienvenue dans votre espace marin, plus qu'un site, c'est un espace où vous pourrez découvrir et enregistrer vos observations marines !</p>

    <ul>
        <li><a href="especes.php">Especes</a></li>
        <li> <a href="connexion.php">Connexion</a></li>
        <li> <a href="vueEnsemble.php">Vue d'ensemble</a></li>
        <li><a href="carnetPlonge.php">Carnet de plongée</a></li>
        <li><a href="especeFav.php">Especes favorites</a></li>
        <li><a href="observation.php">Observation</a></li>
    </ul>

    <h2>Page d'accueil</h2>


    <h2>Résultats de la base de données :</h2>

    <ul>
        <?php foreach ($results as $row) { ?>
            <li>ID: <?= htmlspecialchars($row['nom_commun']) ?>
            </li>
        <?php } ?>
    </ul>
</body>

</html>
