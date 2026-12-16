<?php
// src/fonctions.php — fonctions communes à toutes les pages.

/** Échappement HTML à l'affichage (atelier 2). On stocke brut, on échappe en sortie. */
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

/** Jeton CSRF de la session, créé à la première demande (atelier 4). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));   // générateur cryptographiquement sûr
    }
    return $_SESSION['csrf'];
}

/** Champ caché à placer dans CHAQUE formulaire POST. */
function champ_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** À appeler en tête de CHAQUE traitement POST : refuse toute requête sans le bon jeton. */
function verifier_csrf(): void
{
    $attendu = $_SESSION['csrf'] ?? '';
    $recu    = $_POST['csrf'] ?? '';
    // jeton absent des deux côtés, ou tableau envoyé à la place d'une chaîne : refusé
    if ($attendu === '' || !is_string($recu) || !hash_equals($attendu, $recu)) {
        http_response_code(403);
        exit('Requête refusée.');
    }
}

/** Redirige et ARRÊTE le script (sans exit, la suite de la page partirait quand même). */
function rediriger(string $page): never
{
    header('Location: ' . $page);
    exit;
}

/** Réserve une page aux joueurs connectés. */
function exiger_connexion(): void
{
    if (!isset($_SESSION['id_utilisateur'])) {
        rediriger('index.php');
    }
}


/** Message à afficher UNE fois, sur la page suivante (après une redirection). */
function flash(string $texte, string $type = 'info'): void
{
    $_SESSION['flash'] = ['texte' => $texte, 'type' => $type];   // type : info, succes ou erreur
}


/** Adresse IP du visiteur. */
function adresse_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    // Sur Render, le site est derrière un proxy : REMOTE_ADDR est l'adresse du proxy,
    // la même pour tout le monde. L'adresse du visiteur est dans X-Forwarded-For.
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $liste = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($liste[0]);
    }

    // la colonne adresse_ip est de type INET : on n'envoie qu'une adresse valide
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        $ip = '0.0.0.0';
    }
    return $ip;
}