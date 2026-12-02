<?php
// Carnet de plongée :
// - liste les plongées de l'utilisateur connecté (données de la BD)
// - formulaire pour ajouter une plongée (site, date, prof. max, durée, temps au fond, température, visibilité, note /5, notes perso)
// - liens vers les autres pages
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

class PlongeeRepository { //accès BD pour les plongées
    public function __construct(private PDO $pdo) {
    }

    public function lister(int $idUtilisateur): array { //récupère les plongées de l'utilisateur
        $stmt = $this->pdo->prepare(
            "SELECT p.*, s.Nom AS site
             FROM Plongee p
             JOIN Site_plongee s ON s.id = p.id_site_plongee
             WHERE p.id_utilisateur = :u
             ORDER BY p.date_plongee DESC"
        );
        $stmt->execute(['u' => $idUtilisateur]);
        return $stmt->fetchAll();
    }

    public function sites(): array { //liste des sites
        return $this->pdo->query("SELECT id, Nom FROM Site_plongee ORDER BY Nom")->fetchAll();
    }

    public function siteExiste(int $idSite): bool { //vérifie que le site existe
        $stmt = $this->pdo->prepare("SELECT 1 FROM Site_plongee WHERE id = :id");
        $stmt->execute(['id' => $idSite]);
        return (bool)$stmt->fetchColumn();
    }

    public function ajouter(array $d, int $idUtilisateur): void { //insère une nouvelle plongée
        $stmt = $this->pdo->prepare(
            "INSERT INTO Plongee (date_plongee, profondeur_max, duree, temps_fond, temperature,
                                  visibilite, notes_personnelles, notation, id_site_plongee, id_utilisateur)
             VALUES (:date, :prof, :duree, :fond, :temp, :visi, :notes, :note, :site, :u)"
        );
        $stmt->execute($d + ['u' => $idUtilisateur]);
    }
}

$repo = new PlongeeRepository($pdo);
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') { //formulaire d'ajout
    $site = (int)($_POST['site'] ?? 0);

    if (!$repo->siteExiste($site)) {
        $erreurs[] = $t['err_site'];
    } else {
        $repo->ajouter([
            'date'  => $_POST['date'] ?? '',
            'prof'  => (int)($_POST['prof'] ?? 0),
            'duree' => $_POST['duree'] ?? '00:00:00',
            'fond'  => $_POST['fond'] ?? '00:00:00',
            'temp'  => (float)($_POST['temp'] ?? 0),
            'visi'  => (float)($_POST['visi'] ?? 0),
            'notes' => trim(strip_tags($_POST['notes'] ?? '')),
            'note'  => max(0, min(5, (int)($_POST['note'] ?? 0))),
            'site'  => $site,
        ], $idUtilisateur);
        header('Location: carnetPlonge.php');
        exit;
    }
}

$plongees = $repo->lister($idUtilisateur); //préparation de l'affichage
$afficherForm = isset($_GET['ajouter']) || !empty($erreurs);
$sites = $afficherForm ? $repo->sites() : [];
?>

<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($t['menu_carnet']) ?></title>
</head>

<body>
    <p>
        <a href="<?= htmlspecialchars(lienLangue('fr')) ?>">Français</a> |
        <a href="<?= htmlspecialchars(lienLangue('en')) ?>">English</a>
    </p>

    <a href="index.php"><?= htmlspecialchars($t['accueil']) ?></a>
    <a href="especeFav.php"><?= htmlspecialchars($t['menu_favoris']) ?></a>
    <a href="connexion.php?deconnexion=1"><?= htmlspecialchars($t['deconnexion']) ?></a>
    <h1><?= htmlspecialchars($t['carnet_titre']) ?></h1>

    <?php foreach ($erreurs as $e) { ?>
        <p style="color:red"><?= htmlspecialchars($e) ?></p>
    <?php } ?>

    <?php if (!$afficherForm) { ?>
        <a href="carnetPlonge.php?ajouter=1"><button><?= htmlspecialchars($t['carnet_ajouter']) ?></button></a>
    <?php } else { ?>
        <h2><?= htmlspecialchars($t['carnet_nouvelle']) ?></h2>
        <form method="post">
            <label><?= htmlspecialchars($t['site']) ?>
                <select name="site" required>
                    <?php foreach ($sites as $s) { ?>
                        <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['Nom']) ?></option> <!--htmlspecialchers pour échaper les caractères spéciaux-->
                    <?php } ?>
                </select>
            </label><br>
            <label><?= htmlspecialchars($t['date']) ?> <input type="date" name="date" required></label><br>
            <label><?= htmlspecialchars($t['carnet_prof']) ?> <input type="number" name="prof" min="0" required></label><br>
            <label><?= htmlspecialchars($t['carnet_duree']) ?> <input type="time" name="duree" step="1" required></label><br>
            <label><?= htmlspecialchars($t['carnet_fond']) ?> <input type="time" name="fond" step="1" required></label><br>
            <label><?= htmlspecialchars($t['carnet_temp']) ?> <input type="number" step="0.1" name="temp" required></label><br>
            <label><?= htmlspecialchars($t['carnet_visi']) ?> <input type="number" step="0.1" name="visi" required></label><br>
            <label><?= htmlspecialchars($t['carnet_note']) ?> <input type="number" name="note" min="0" max="5" required></label><br>
            <label><?= htmlspecialchars($t['carnet_notes']) ?> <textarea name="notes" maxlength="500"></textarea></label><br>
            <button type="submit"><?= htmlspecialchars($t['enregistrer']) ?></button>
            <a href="carnetPlonge.php"><?= htmlspecialchars($t['annuler']) ?></a>
        </form>
    <?php } ?>

    <table border="1">
        <tr>
            <th><?= htmlspecialchars($t['site']) ?></th>
            <th><?= htmlspecialchars($t['date']) ?></th>
            <th><?= htmlspecialchars($t['carnet_col_prof']) ?></th>
            <th><?= htmlspecialchars($t['carnet_duree']) ?></th>
            <th><?= htmlspecialchars($t['carnet_fond']) ?></th>
            <th><?= htmlspecialchars($t['carnet_col_temp']) ?></th>
            <th><?= htmlspecialchars($t['carnet_visi']) ?></th>
            <th><?= htmlspecialchars($t['carnet_note']) ?></th>
            <th><?= htmlspecialchars($t['carnet_notes']) ?></th>
        </tr>
        <?php foreach ($plongees as $p) { ?>
            <tr>
                <td><?= htmlspecialchars($p['site']) ?></td>
                <td><?= htmlspecialchars($p['date_plongee']) ?></td>
                <td><?= htmlspecialchars($p['profondeur_max']) ?></td>
                <td><?= htmlspecialchars($p['duree']) ?></td>
                <td><?= htmlspecialchars($p['temps_fond']) ?></td>
                <td><?= htmlspecialchars($p['temperature']) ?></td>
                <td><?= htmlspecialchars($p['visibilite']) ?></td>
                <td><?= htmlspecialchars($p['notation']) ?>/5</td>
                <td><?= htmlspecialchars($p['notes_personnelles'] ?? '') ?></td>
            </tr>
        <?php } ?>
    </table>
</body>

</html>
