<?php
/*
 * Gestion de la langue (i18n) : lit ou écrit le cookie 'language' et charge les traductions.
 * À inclure tout en haut de chaque page, avant tout affichage.
 */
const LANGUES = ['fr', 'en'];
const LANGUE_DEFAUT = 'fr';

// Changement de langue demandé (?lang=en) : on mémorise le choix dans un cookie de 30 jours
if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], LANGUES, true)) {
    setcookie('language', $_GET['lang'], [
        'expires' => time() + (30 * 24 * 60 * 60),
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);
    $_COOKIE['language'] = $_GET['lang']; // pour que la page courante utilise déjà la nouvelle langue
}

// Langue à utiliser : celle du cookie si elle est valide, sinon la langue par défaut
$language = $_COOKIE['language'] ?? LANGUE_DEFAUT;
if (!is_string($language) || !in_array($language, LANGUES, true)) {
    $language = LANGUE_DEFAUT;
}

// Charge le tableau de traductions de cette langue
$t = require __DIR__ . '/lang/' . $language . '.php';

// Lien vers la page courante dans une autre langue (conserve les autres paramètres de l'adresse)
function lienLangue(string $lang): string {
    return '?' . http_build_query(['lang' => $lang] + $_GET);
}

