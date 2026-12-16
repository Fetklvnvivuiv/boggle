<?php
// parties.php : page 2, la liste des parties du joueur (données fictives pour l'instant)
require __DIR__ . '/../src/session.php';
require __DIR__ . '/../src/fonctions.php';
require __DIR__ . '/../src/gabarit.php';

// page réservée aux joueurs connectés
exiger_connexion();

// Données fictives : elles seront remplacées par les tables partie et participer du L2 en groupe
$parties = [
    ['date' => '12/12/2026', 'salon' => 'Les rapides', 'joueurs' => 3, 'score' => 14, 'statut' => 'Terminée'],
    ['date' => '10/12/2026', 'salon' => 'Mots longs', 'joueurs' => 2, 'score' => 9, 'statut' => 'Terminée'],
    ['date' => '08/12/2026', 'salon' => 'Entre amis', 'joueurs' => 4, 'score' => 0, 'statut' => 'Abandonnée'],
];

entete('Mes parties');
?>
<div class="carte">
    <h1>Mes parties</h1>
    <p>Bonjour <strong><?= e($_SESSION['pseudonyme']) ?></strong>, prêt pour une nouvelle grille ?</p>

    <a class="bouton" href="nouvelle-partie.php">Nouvelle partie</a>

    <table class="tableau">
        <caption>Vos dernières parties</caption>
        <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Salon</th>
                <th scope="col">Joueurs</th>
                <th scope="col">Score</th>
                <th scope="col">Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($parties as $partie): ?>
                <tr>
                    <td><?= e($partie['date']) ?></td>
                    <td><?= e($partie['salon']) ?></td>
                    <td><?= $partie['joueurs'] ?></td>
                    <td><?= $partie['score'] ?></td>
                    <td><?= e($partie['statut']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php pied(); ?>