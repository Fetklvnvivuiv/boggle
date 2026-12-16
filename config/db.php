<?php
// config/db.php — connexion PDO à la base PostgreSQL du module L2.
// Le site se connecte avec le rôle boggle_web (moindre privilège, 02_securite.sql du L2).
require_once __DIR__ . '/config.php';

try {
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
        config('DB_HOST'),
        config('DB_PORT') ?? '5432',
        config('DB_NAME'),
        config('DB_SSLMODE') ?? 'prefer'    // Neon exigera « require »
    );

    $pdo = new PDO($dsn, config('DB_USER'), config('DB_PASS'), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // une erreur SQL lève une exception
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // lignes en tableaux associatifs
        PDO::ATTR_EMULATE_PREPARES   => false,                    // vraies requêtes préparées
    ]);
} catch (PDOException $e) {
    // Le détail technique va dans le journal, jamais à l'écran (ANSSI, CNIL fiche 18).
    error_log('Connexion à la base impossible : ' . $e->getMessage());
    http_response_code(500);
    exit('Le service est momentanément indisponible.');
}