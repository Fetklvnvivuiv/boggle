<?php
// nouvelle-partie.php : page provisoire, elle tient la place du futur jeu
require __DIR__ . '/../src/session.php';
require __DIR__ . '/../src/fonctions.php';
require __DIR__ . '/../src/gabarit.php';

exiger_connexion();

entete('Nouvelle partie');
?>
<div class="carte carte-etroite">
    <h1>Grille en préparation</h1>
    <p>La partie commence bientôt : le moteur de jeu prépare votre grille.</p>
    <div class="grille grille-attente" aria-hidden="true">
        <?php for ($i = 0; $i < 16; $i++): ?>
            <span class="de">?</span>
        <?php endfor; ?>
    </div>
    <p><a href="parties.php">Retour à mes parties</a></p>
</div>
<?php pied(); ?>
