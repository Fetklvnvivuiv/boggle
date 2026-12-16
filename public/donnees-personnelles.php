<?php
// donnees-personnelles.php : information des joueurs sur leurs données (CNIL, fiche 12)
require __DIR__ . '/../src/session.php';
require __DIR__ . '/../src/fonctions.php';
require __DIR__ . '/../src/gabarit.php';

entete('Données personnelles');
?>
<div class="carte">
    <h1>Vos données personnelles</h1>

    <h2>Ce que nous enregistrons</h2>
    <ul>
        <li><strong>Votre pseudonyme</strong> : il vous identifie auprès des autres joueurs.</li>
        <li><strong>Votre adresse e-mail</strong> : pour vous connecter et recevoir un lien si vous oubliez votre mot de passe.</li>
        <li><strong>Votre mot de passe</strong>, uniquement sous forme hachée : personne ne peut le relire, pas même nous.</li>
        <li><strong>Vos tentatives de connexion</strong> (adresse saisie, adresse IP, date) : pour bloquer les attaques. Elles sont supprimées au bout de 6 mois.</li>
    </ul>
    <p>Nous ne demandons ni nom, ni prénom, ni date de naissance, ni téléphone.</p>

    <h2>Où sont-elles stockées ?</h2>
    <p>Dans l'Union européenne : base de données et site hébergés à Francfort (Allemagne).</p>

    <h2>Vos droits</h2>
    <p>Vous pouvez demander à consulter, corriger ou supprimer vos données. La suppression d'un compte
       efface vos données personnelles ; seul un pseudonyme anonyme reste dans l'historique des parties.</p>

    <p><a href="index.php">Retour à l'accueil</a></p>
</div>
<?php pied(); ?>