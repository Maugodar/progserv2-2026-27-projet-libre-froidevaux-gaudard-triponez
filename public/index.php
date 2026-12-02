<?php
require_once __DIR__ . '/traduction.php'; // langue (cookie) et traductions : doit rester avant tout affichage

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
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($t['titre_site']) ?></title>
</head>

<body>
    <p>
        <a href="<?= htmlspecialchars(lienLangue('fr')) ?>">Français</a> |
        <a href="<?= htmlspecialchars(lienLangue('en')) ?>">English</a>
    </p>

    <h1><?= htmlspecialchars($t['titre_accueil']) ?></h1>

    <p><?= htmlspecialchars($t['bienvenue']) ?></p>

    <ul>
        <li><a href="especes.php"><?= htmlspecialchars($t['menu_especes']) ?></a></li>
        <li><a href="connexion.php"><?= htmlspecialchars($t['menu_connexion']) ?></a></li>
        <li><a href="vueEnsemble.php"><?= htmlspecialchars($t['menu_vue_ensemble']) ?></a></li>
        <li><a href="carnetPlonge.php"><?= htmlspecialchars($t['menu_carnet']) ?></a></li>
        <li><a href="especeFav.php"><?= htmlspecialchars($t['menu_favoris']) ?></a></li>
        <li><a href="observation.php"><?= htmlspecialchars($t['menu_observation']) ?></a></li>
    </ul>

    <h2><?= htmlspecialchars($t['titre_accueil']) ?></h2>


    <h2><?= htmlspecialchars($t['resultats_bdd']) ?></h2>

    <ul>
        <?php foreach ($results as $row) { ?>
            <li><?= htmlspecialchars($t['espece']) ?> : <?= htmlspecialchars($row['nom_commun']) ?></li>
        <?php } ?>
    </ul>
</body>

</html>
