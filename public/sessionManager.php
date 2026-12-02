<?php
// Fichier pour regrouper tous les bouts de code session_start()
class SessionManager {
    public static function demarrer(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function estConnecte(): bool {
        self::demarrer();
        return isset($_SESSION['id_utilisateur']);
    }

    /** Enregistre l'utilisateur connecté dans la session. */
    public static function connecter(int $idUtilisateur): void {
        self::demarrer();
        session_regenerate_id(true);
        $_SESSION['id_utilisateur'] = $idUtilisateur;
    }

    public static function deconnecter(): void {
        self::demarrer();
        $_SESSION = [];
        session_destroy();
    }

    /** Pour les pages protégées : redirige vers connexion.php si personne n'est connecté, sinon retourne l'id. */
    public static function exigerConnexion(): int {
        if (!self::estConnecte()) {
            header('Location: connexion.php');
            exit;
        }
        return (int)$_SESSION['id_utilisateur'];
    }
}
