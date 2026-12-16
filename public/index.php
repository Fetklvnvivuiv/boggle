<?php
// public/index.php — page 1 : accueil (se connecter, créer un compte, récupérer son mot de passe)
require __DIR__ . '/../src/session.php';
require __DIR__ . '/../src/fonctions.php';
require __DIR__ . '/../src/gabarit.php';

// Un joueur déjà connecté va directement à la liste de ses parties (page 2)
if (isset($_SESSION['id_utilisateur'])) {
    rediriger('parties.php');
}

// Grille de décor : 16 dés, comme un vrai plateau 4 x 4
$decor = str_split('BOGGLEMOTSAVRINE');

entete('Accueil');
?>
<section class="accueil">
    <div class="presentation">
        <h1>Trouvez un maximum de mots avant la fin du sablier</h1>
        <p>Reliez des lettres voisines de la grille pour former des mots. Affrontez d'autres joueurs en ligne : le plus long mot rapporte le plus de points.</p>
        <div class="grille" aria-hidden="true">
            <?php foreach ($decor as $lettre): ?>
                <span class="de"><?= $lettre ?></span>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="carte">
        <h2>Se connecter</h2>
        <form method="post" action="connexion.php">
            <?= champ_csrf() ?>
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" autocomplete="email" required>

            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>

            <button type="submit" class="bouton">Jouer</button>
        </form>
        <p><a href="mot-de-passe-oublie.php">Mot de passe oublié ?</a></p>
        <hr>
        <p>Pas encore de compte ?</p>
        <a class="bouton bouton-secondaire" href="inscription.php">Créer un compte</a>
    </div>
</section>
<?php pied(); ?>