<?php
// deconnexion.php : ferme la session du joueur
require __DIR__ . '/../src/session.php';
require __DIR__ . '/../src/fonctions.php';

// la déconnexion se fait en POST avec le jeton CSRF (bouton du bandeau) :
// un simple lien pourrait être déclenché par un autre site
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('index.php');
}
verifier_csrf();

$_SESSION = [];                                    // 1. on vide les données de la session
setcookie(session_name(), '', time() - 3600, '/'); // 2. on demande au navigateur d'effacer le cookie
session_destroy();                                 // 3. on détruit la session sur le serveur

// nouvelle session vide, juste pour afficher le message sur l'accueil
session_start();
flash("Vous êtes déconnecté. À bientôt !", "succes");
rediriger('index.php');