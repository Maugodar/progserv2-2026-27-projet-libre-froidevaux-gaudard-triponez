<?php
// Formulaire de connexion : demande adresse e-mail et mot de passe.
// Si la personne n'a pas de compte, elle peut en créer un (inscription).
// Textes et messages d'erreur traduits (FR/EN) selon le cookie 'language' (voir traduction.php).
require_once __DIR__ . '/traduction.php';
session_start();
require_once __DIR__ . '/../src/db/User.php';
require_once __DIR__ . '/../src/db/UserManager.php';
require_once __DIR__ . '/../src/sessionManager.php';
SessionManager::demarrer();
require_once __DIR__ . '/../src/User.php';
require_once __DIR__ . '/../src/UserManager.php';

const DATABASE_CONFIGURATION_FILE = __DIR__ . '/../config/database.ini'; //connexion a la BD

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

class Validateur { //vérification de donnée saisie
    public static function nettoyer(string $valeur): string {
        return trim(strip_tags($valeur));
    }

    public static function emailValide(string $email): bool {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 60;
    }

    public static function motDePasseValide(string $mdp): bool {
        return strlen($mdp) >= 8;
    }
}

$repo = new UserManager($pdo);
$erreurs = [];

if (isset($_GET['deconnexion'])) { //Déconnexion
    SessionManager::deconnecter();
    header('Location: connexion.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') { //traitement du formulaire
    $action = $_POST['action'] ?? '';
    $email = Validateur::nettoyer($_POST['email'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';

    if (!Validateur::emailValide($email)) {
        $erreurs[] = $t['err_email'];
    }

    if ($action === 'inscription') {
        $nom = Validateur::nettoyer($_POST['nom'] ?? '');
        $prenom = Validateur::nettoyer($_POST['prenom'] ?? '');

        if (!Validateur::motDePasseValide($mdp)) {
            $erreurs[] = $t['err_mdp_court'];
        }
        if ($nom === '' || $prenom === '') {
            $erreurs[] = $t['err_nom_prenom'];
        }
        if (empty($erreurs) && $repo->emailExiste($email)) {
            $erreurs[] = $t['err_email_utilise'];
        }
        if (empty($erreurs)) {
            $user = new User(null, $nom, $prenom, $email, $mdp);
            $id = $repo->inscrire($user);
            SessionManager::connecter($id);
            header('Location: carnetPlonge.php');
            exit;
        }
    } elseif ($action === 'connexion' && empty($erreurs)) {
        $id = $repo->connecter($email, $mdp);
        if ($id !== null) {
            SessionManager::connecter($id);
            header('Location: carnetPlonge.php');
            exit;
        }
        $erreurs[] = $t['err_identifiants'];
    }
}
?>

<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($t['conn_titre']) ?></title>
</head>

<body>
    <p>
        <a href="<?= htmlspecialchars(lienLangue('fr')) ?>">Français</a> |
        <a href="<?= htmlspecialchars(lienLangue('en')) ?>">English</a>
    </p>

    <a href="index.php"><?= htmlspecialchars($t['accueil']) ?></a>
    <?php if (isset($_SESSION['id_utilisateur'])) { ?>
        <a href="connexion.php?deconnexion=1"><?= htmlspecialchars($t['deconnexion']) ?></a>
    <a href="index.php">Accueil</a>
    <?php if (SessionManager::estConnecte()) { ?>
        <a href="connexion.php?deconnexion=1">Se déconnecter</a>
    <?php } ?>
    <h1><?= htmlspecialchars($t['conn_titre']) ?></h1>

    <?php foreach ($erreurs as $e) { ?>
        <p style="color:red"><?= htmlspecialchars($e) ?></p>
    <?php } ?>

    <form method="post">
        <input type="hidden" name="action" value="connexion">
        <label><?= htmlspecialchars($t['conn_email']) ?> <input type="email" name="email" required></label><br>
        <label><?= htmlspecialchars($t['conn_mdp']) ?> <input type="password" name="mot_de_passe" required></label><br>
        <button type="submit"><?= htmlspecialchars($t['conn_bouton']) ?></button>
    </form>

    <h2><?= htmlspecialchars($t['conn_inscription_titre']) ?></h2>
    <form method="post">
        <input type="hidden" name="action" value="inscription">
        <label><?= htmlspecialchars($t['conn_nom']) ?> <input type="text" name="nom" required></label><br>
        <label><?= htmlspecialchars($t['conn_prenom']) ?> <input type="text" name="prenom" required></label><br>
        <label><?= htmlspecialchars($t['conn_email']) ?> <input type="email" name="email" required></label><br>
        <label><?= htmlspecialchars($t['conn_mdp']) ?> <input type="password" name="mot_de_passe" required minlength="8"></label><br>
        <button type="submit"><?= htmlspecialchars($t['conn_sinscrire']) ?></button>
    </form>
</body>

</html>
