<?php
/*
 * Page "Vue d'ensemble" : résumé chiffré de l'activité de l'utilisateur.
 * - Nombre de plongées, d'observations, d'espèces observées, de favoris et d'espèces au catalogue.
 * Données calculées depuis la base (tables Plongee, Observation, Favori, Especes).
 * Textes traduits (FR/EN) selon le cookie 'language' (voir traduction.php).
 * POO : classe VueEnsemble qui regroupe les statistiques d'un utilisateur.
 */
require_once __DIR__ . '/traduction.php';
session_start();
require_once __DIR__ . '/../src/sessionManager.php';
SessionManager::demarrer();

if (!isset($_SESSION['id_utilisateur'])) {
    header('Location: connexion.php');
    exit;
}
$idUtilisateur = (int)$_SESSION['id_utilisateur']; //récupère l'id de l'utilisateur connecter

require_once __DIR__ . '/Database.php';

class VueEnsemble {
    public function __construct(private PDO $pdo, private int $idUtilisateur) {
    }

    private function compter(string $sql): int {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['u' => $this->idUtilisateur]);
        return (int)$stmt->fetchColumn();
    }

    public function nbPlongees(): int {
        return $this->compter("SELECT COUNT(*) FROM Plongee WHERE id_utilisateur = :u");
    }

    public function nbObservations(): int {
        return $this->compter("SELECT COUNT(*) FROM Observation WHERE id_utilisateur = :u");
    }

    public function nbEspecesObservees(): int {
        return $this->compter("SELECT COUNT(DISTINCT id_especes) FROM Observation WHERE id_utilisateur = :u");
    }

    public function nbFavoris(): int {
        return $this->compter("SELECT COUNT(*) FROM Favori WHERE id_utilisateur = :u");
    }

    public function nbEspeces(): int {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM Especes")->fetchColumn();
    }
}

$vue = new VueEnsemble(Database::getConnexion(), $idUtilisateur);
?>

<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($t['menu_vue_ensemble']) ?></title>
</head>

<body>
    <p>
        <a href="<?= htmlspecialchars(lienLangue('fr')) ?>">Français</a> |
        <a href="<?= htmlspecialchars(lienLangue('en')) ?>">English</a>
    </p>

    <a href="index.php"><?= htmlspecialchars($t['accueil']) ?></a>
    <a href="connexion.php?deconnexion=1"><?= htmlspecialchars($t['deconnexion']) ?></a>
    <h1><?= htmlspecialchars($t['menu_vue_ensemble']) ?></h1>

    <ul>
        <li><?= htmlspecialchars($t['vue_plongees']) ?> : <?= $vue->nbPlongees() ?></li>
        <li><?= htmlspecialchars($t['vue_observations']) ?> : <?= $vue->nbObservations() ?></li>
        <li><?= htmlspecialchars($t['vue_especes_observees']) ?> : <?= $vue->nbEspecesObservees() ?> <?= htmlspecialchars($t['vue_sur']) ?> <?= $vue->nbEspeces() ?></li>
        <li><?= htmlspecialchars($t['vue_favoris']) ?> : <?= $vue->nbFavoris() ?></li>
    </ul>
</body>

</html>
