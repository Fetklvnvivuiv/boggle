<?php
// src/gabarit.php — en-tête et pied de page communs : l'identité graphique du site.

function entete(string $titre): void
{
    $connecte = isset($_SESSION['id_utilisateur']);
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> · Boggle en ligne</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="bandeau">
    <a class="logo" href="index.php" aria-label="Boggle en ligne, accueil">
        <?php foreach (str_split('BOGGLE') as $lettre): ?><span class="de"><?= $lettre ?></span><?php endforeach; ?>
    </a>
    <?php if ($connecte): ?>
        <nav class="menu">
            <span>Joueur : <strong><?= e($_SESSION['pseudonyme'] ?? '') ?></strong></span>
            <!-- Déconnexion en POST avec jeton CSRF : un lien GET pourrait être déclenché par un autre site -->
            <form method="post" action="deconnexion.php">
                <?= champ_csrf() ?>
                <button type="submit" class="bouton-lien">Se déconnecter</button>
            </form>
        </nav>
    <?php endif; ?>
</header>
<main>
    <?php
    // Message flash : affiché une fois, puis effacé
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if ($flash !== null): ?>
        <p class="message message-<?= e($flash['type']) ?>" role="status"><?= e($flash['texte']) ?></p>
    <?php endif;
}

function pied(): void
{
    ?>
</main>
<footer class="pied">Boggle en ligne · SAE BUT Informatique · Université Gustave Eiffel · <a href="donnees-personnelles.php">Données personnelles</a></footer></body>
</html>
    <?php
}