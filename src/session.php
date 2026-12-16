<?php
// src/session.php — le SEUL endroit où la session démarre (séance 4, ateliers 5 et 6).
ini_set('session.use_strict_mode', '1');    // un identifiant inconnu du serveur est remplacé
ini_set('session.use_only_cookies', '1');   // jamais d'identifiant de session dans l'URL

// Derrière le proxy de Render, PHP reçoit du HTTP : le protocole d'origine est dans X-Forwarded-Proto.
$https = ($_SERVER['HTTPS'] ?? '') === 'on'
      || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

session_set_cookie_params([
    'lifetime' => 0,          // le cookie meurt à la fermeture du navigateur
    'path'     => '/',
    'httponly' => true,       // invisible à JavaScript (vol par XSS)
    'secure'   => $https,     // HTTPS uniquement, en production
    'samesite' => 'Lax',      // pas envoyé sur une requête venue d'un autre site (CSRF)
]);


// En-têtes de sécurité envoyés sur toutes les pages (recommandations ANSSI)
// CSP : le navigateur ne charge que nos propres fichiers, et n'exécute AUCUN script.
// Même si une faille XSS passait, le code injecté ne serait pas exécuté.
header("Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
// Interdit d'afficher le site dans une iframe d'un autre site (contre le « clickjacking »)
header('X-Frame-Options: DENY');
// Le navigateur ne doit pas deviner le type d'un fichier
header('X-Content-Type-Options: nosniff');
// L'adresse de nos pages n'est pas transmise aux autres sites
header('Referrer-Policy: same-origin');
// En ligne : le navigateur utilisera toujours HTTPS pour ce site pendant un an
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}

session_start();