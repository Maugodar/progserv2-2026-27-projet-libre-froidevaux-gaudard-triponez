<?php
/*
 * Page "Espèces" : catalogue des espèces (coraux, mammifères marins, poissons).
 * - Liste les espèces avec recherche par nom et filtre par type.
 * - ?id=X affiche la fiche détaillée d'une espèce.
 * Données lues dans la base (tables Especes, Coraux, Mammiferes, Poisson).
 * Textes traduits (FR/EN) selon le cookie 'language' (voir traduction.php).
 * POO : héritage (Espece -> Corail / Mammifere / Poisson) et repository.
 */
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/traduction.php';

abstract class Espece {
    protected const CHAMPS = []; // clé de traduction du libellé => colonne SQL propre au type

    public function __construct(private array $ligne) {
    }

    public function get(string $colonne): string {
        return (string)($this->ligne[$colonne] ?? '');
    }

    /** Caractéristiques propres au type d'espèce (non vides uniquement). */
    public function caracteristiques(): array {
        $res = [];
        foreach (static::CHAMPS as $cleLibelle => $colonne) {
            if ($this->get($colonne) !== '') {
                $res[$cleLibelle] = $this->get($colonne);
            }
        }
        return $res;
    }
}

class Corail extends Espece {
    protected const CHAMPS = ['champ_type_squelette' => 'type_squelette', 'champ_forme' => 'forme', 'champ_couleur' => 'couleur'];
}

class Mammifere extends Espece {
    protected const CHAMPS = ['champ_taille_moyenne' => 'taille_moyenne', 'champ_regime' => 'regime_mammifere', 'champ_statut' => 'statut_conservation'];
}

class Poisson extends Espece {
    protected const CHAMPS = ['champ_taille_max' => 'taille_max', 'champ_milieu' => 'milieu', 'champ_regime' => 'regime_poisson'];
}

class EspecesRepository {
    public const TYPES = ['corail' => 'Corail', 'mammifère' => 'Mammifère marin', 'poisson' => 'Poisson'];

    private const CLASSES = [
        'corail' => Corail::class, 'coraux' => Corail::class,
        'mammifère' => Mammifere::class, 'mammifere' => Mammifere::class,
        'poisson' => Poisson::class, 'poissons' => Poisson::class,
    ];

    private const SELECT = "SELECT e.*,
            c.type_squelette, c.forme, c.couleur,
            m.taille_moyenne, m.regime AS regime_mammifere, m.statut_conservation,
            p.taille_max, p.milieu, p.regime AS regime_poisson
        FROM Especes e
        LEFT JOIN Coraux c ON c.id_especes = e.id
        LEFT JOIN Mammiferes m ON m.id_especes = e.id
        LEFT JOIN Poisson p ON p.id_especes = e.id";

    public function __construct(private PDO $pdo) {
    }

    /** Crée Corail, Mammifere ou Poisson selon la colonne Type_especes. */
    private function creer(array $ligne): Espece {
        $classe = self::CLASSES[mb_strtolower(trim($ligne['Type_especes']))];
        return new $classe($ligne);
    }

    /** @return Espece[] */
    public function lister(string $type = '', string $terme = ''): array {
        $stmt = $this->pdo->prepare(
            self::SELECT . " WHERE (:type = '' OR e.Type_especes = :type2)
                AND (e.Nom_commun LIKE :t1 OR e.Nom_scientifique LIKE :t2)
             ORDER BY e.Nom_commun"
        );
        $stmt->execute(['type' => $type, 'type2' => $type, 't1' => "%$terme%", 't2' => "%$terme%"]);
        return array_map(fn($ligne) => $this->creer($ligne), $stmt->fetchAll());
    }

    public function trouver(int $id): ?Espece {
        $stmt = $this->pdo->prepare(self::SELECT . " WHERE e.id = :id");
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch();
        return $ligne ? $this->creer($ligne) : null;
    }
}

$repo = new EspecesRepository(Database::getConnexion());

$terme = is_string($_GET['recherche'] ?? null) ? trim(strip_tags($_GET['recherche'])) : '';
$type = $_GET['type'] ?? '';
$type = is_string($type) && isset(EspecesRepository::TYPES[$type]) ? $type : '';
$idDetail = (int)($_GET['id'] ?? 0);

$espece = $idDetail > 0 ? $repo->trouver($idDetail) : null;
$especes = $espece === null ? $repo->lister($type, $terme) : [];

// types d'espèces : valeur en base => texte traduit
$typesTraduits = [
    'corail' => $t['type_corail'],
    'mammifère' => $t['type_mammifere'],
    'poisson' => $t['type_poisson'],
];
$libelleType = fn(string $valeur) => $typesTraduits[mb_strtolower(trim($valeur))] ?? $valeur;
?>

<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($t['especes_titre']) ?></title>
</head>

<body>
    <p>
        <a href="<?= htmlspecialchars(lienLangue('fr')) ?>">Français</a> |
        <a href="<?= htmlspecialchars(lienLangue('en')) ?>">English</a>
    </p>

    <a href="index.php"><?= htmlspecialchars($t['accueil']) ?></a>

    <?php if ($espece !== null) { ?>
        <a href="especes.php"><?= htmlspecialchars($t['retour_liste']) ?></a>
        <h1><?= htmlspecialchars($espece->get('Nom_commun')) ?></h1>
        <p><em><?= htmlspecialchars($espece->get('Nom_scientifique')) ?></em> (<?= htmlspecialchars($libelleType($espece->get('Type_especes'))) ?>)</p>

        <ul>
            <li><?= htmlspecialchars($t['famille']) ?> : <?= htmlspecialchars($espece->get('Famille')) ?></li>
            <li><?= htmlspecialchars($t['habitat']) ?> : <?= htmlspecialchars($espece->get('Habitat')) ?></li>
            <li><?= htmlspecialchars($t['profondeur']) ?> : <?= htmlspecialchars($espece->get('Profondeur')) ?></li>
            <?php foreach ($espece->caracteristiques() as $cleLibelle => $valeur) { ?>
                <li><?= htmlspecialchars($t[$cleLibelle]) ?> : <?= htmlspecialchars($valeur) ?></li>
            <?php } ?>
        </ul>

        <h2><?= htmlspecialchars($t['description']) ?></h2>
        <p><?= htmlspecialchars($espece->get('Description')) ?></p>

        <h2><?= htmlspecialchars($t['enjeux']) ?></h2>
        <p><?= htmlspecialchars($espece->get('Enjeux')) ?></p>
    <?php } else { ?>
        <h1><?= htmlspecialchars($t['especes_titre']) ?></h1>

        <?php if ($idDetail > 0) { ?>
            <p><?= htmlspecialchars($t['introuvable']) ?></p>
        <?php } ?>

        <form method="get">
            <input type="text" name="recherche" value="<?= htmlspecialchars($terme) ?>">
            <select name="type">
                <option value=""><?= htmlspecialchars($t['tous_types']) ?></option>
                <?php foreach ($typesTraduits as $valeur => $libelle) { ?>
                    <option value="<?= htmlspecialchars($valeur) ?>" <?= $type === $valeur ? 'selected' : '' ?>>
                        <?= htmlspecialchars($libelle) ?>
                    </option>
                <?php } ?>
            </select>
            <button type="submit"><?= htmlspecialchars($t['rechercher']) ?></button>
        </form>

        <p><?= count($especes) ?> <?= htmlspecialchars($t['nb_especes']) ?></p>

        <ul>
            <?php foreach ($especes as $e) { ?>
                <li>
                    <a href="especes.php?id=<?= (int)$e->get('id') ?>"><?= htmlspecialchars($e->get('Nom_commun')) ?></a>
                    (<em><?= htmlspecialchars($e->get('Nom_scientifique')) ?></em>)
                    - <?= htmlspecialchars($libelleType($e->get('Type_especes'))) ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</body>

</html>
