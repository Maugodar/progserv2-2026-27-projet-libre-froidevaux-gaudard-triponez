<?php
// Liste d'espèces favorites :
// - affiche les espèces favorites de l'utilisateur connecté
// - permet d'en ajouter (par recherche) ou d'en supprimer
// Données récupérées dans la base de données.
// Textes traduits (FR/EN) selon le cookie 'language' (voir traduction.php).
require_once __DIR__ . '/traduction.php';
session_start();
require_once __DIR__ . '/../src/sessionManager.php';
SessionManager::demarrer();

if (!isset($_SESSION['id_utilisateur'])) {
    header('Location: connexion.php');
    exit;
}
$idUtilisateur = (int)$_SESSION['id_utilisateur']; //récupère l'id de l'utilisateur connecter

const DATABASE_CONFIGURATION_FILE = __DIR__ . '/../config/database.ini'; //connexion à la BD

$config = parse_ini_file(DATABASE_CONFIGURATION_FILE, true);

if (!$config) {
    throw new Exception("Erreur lors de la lecture du fichier de configuration : " . DATABASE_CONFIGURATION_FILE);
}

$host = $config['host'];
$port = $config['port'];
$database = $config['database'];
$username = $config['username'];
$password = $config['password'];

$pdo = new PDO(
    "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
    $username,
    $password,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

class FavoriRepository { //accès BD pour les favoris
    public function __construct(private PDO $pdo) {
    }

    public function lister(int $idUtilisateur): array {
        $stmt = $this->pdo->prepare(
            "SELECT e.id, e.Nom_commun, e.Nom_scientifique
             FROM Favori f JOIN Especes e ON e.id = f.id_especes
             WHERE f.id_utilisateur = :u"
        );
        $stmt->execute(['u' => $idUtilisateur]);
        return $stmt->fetchAll();
    }

    public function rechercher(string $terme): array {
        $stmt = $this->pdo->prepare(
            "SELECT id, Nom_commun, Nom_scientifique FROM Especes
             WHERE Nom_commun LIKE :t1 OR Nom_scientifique LIKE :t2"
        );
        $stmt->execute(['t1' => "%$terme%", 't2' => "%$terme%"]);
        return $stmt->fetchAll();
    }

    public function ajouter(int $idUtilisateur, int $idEspece): void {
        $stmt = $this->pdo->prepare(
            "INSERT INTO Favori (id_utilisateur, id_especes)
             SELECT :u, :e FROM DUAL
             WHERE NOT EXISTS (SELECT 1 FROM Favori WHERE id_utilisateur = :u AND id_especes = :e)
               AND EXISTS (SELECT 1 FROM Especes WHERE id = :e)"
        );
        $stmt->execute(['u' => $idUtilisateur, 'e' => $idEspece]);
    }

    public function supprimer(int $idUtilisateur, int $idEspece): void {
        $stmt = $this->pdo->prepare("DELETE FROM Favori WHERE id_utilisateur = :u AND id_especes = :e");
        $stmt->execute(['u' => $idUtilisateur, 'e' => $idEspece]);
    }
}

$repo = new FavoriRepository($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idEspece = (int)($_POST['id_espece'] ?? 0);
    if (($_POST['action'] ?? '') === 'supprimer') {
        $repo->supprimer($idUtilisateur, $idEspece);
    } elseif (($_POST['action'] ?? '') === 'ajouter') {
        $repo->ajouter($idUtilisateur, $idEspece);
    }
    header('Location: especeFav.php');
    exit;
}

$favoris = $repo->lister($idUtilisateur);
$terme = is_string($_GET['recherche'] ?? null) ? trim(strip_tags($_GET['recherche'])) : '';
$resultats = $terme !== '' ? $repo->rechercher($terme) : [];
?>

<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($t['menu_favoris']) ?></title>
</head>

<body>
    <p>
        <a href="<?= htmlspecialchars(lienLangue('fr')) ?>">Français</a> |
        <a href="<?= htmlspecialchars(lienLangue('en')) ?>">English</a>
    </p>

    <a href="index.php"><?= htmlspecialchars($t['accueil']) ?></a>
    <a href="connexion.php?deconnexion=1"><?= htmlspecialchars($t['deconnexion']) ?></a>
    <h1><?= htmlspecialchars($t['fav_titre']) ?></h1>

    <ul>
        <?php foreach ($favoris as $e) { ?>
            <li>
                <?= htmlspecialchars($e['Nom_commun']) ?>
                (<em><?= htmlspecialchars($e['Nom_scientifique']) ?></em>)
                <form method="post" style="display:inline">
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="id_espece" value="<?= (int)$e['id'] ?>">
                    <button type="submit"><?= htmlspecialchars($t['supprimer']) ?></button>
                </form>
            </li>
        <?php } ?>
    </ul>

    <h2><?= htmlspecialchars($t['fav_ajouter_titre']) ?></h2>
    <form method="get">
        <input type="text" name="recherche" value="<?= htmlspecialchars($terme) ?>">
        <button type="submit"><?= htmlspecialchars($t['rechercher']) ?></button>
    </form>

    <ul>
        <?php foreach ($resultats as $e) { ?>
            <li>
                <?= htmlspecialchars($e['Nom_commun']) ?>
                <form method="post" style="display:inline">
                    <input type="hidden" name="action" value="ajouter">
                    <input type="hidden" name="id_espece" value="<?= (int)$e['id'] ?>">
                    <button type="submit"><?= htmlspecialchars($t['ajouter']) ?></button>
                </form>
            </li>
        <?php } ?>
    </ul>
</body>

</html>
