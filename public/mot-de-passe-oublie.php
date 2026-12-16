<?php
// mot-de-passe-oublie.php : demande d'un lien de réinitialisation par courriel
require __DIR__ . '/../src/session.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../src/fonctions.php';
require __DIR__ . '/../src/courriel.php';
require __DIR__ . '/../src/gabarit.php';

if (isset($_SESSION['id_utilisateur'])) {
    rediriger('parties.php');
}

$demandeFaite = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));

    // 1. on cherche un compte actif avec cette adresse
    $requete = $pdo->prepare("SELECT id_utilisateur FROM utilisateur WHERE lower(email) = :email AND compte_actif");
    $requete->bindParam(':email', $email, PDO::PARAM_STR);
    $requete->execute();
    $ligne = $requete->fetch();

    if ($ligne !== false) {
        $id = $ligne['id_utilisateur'];

        // 2. pas plus de 3 demandes par heure pour un même compte
        $requete = $pdo->prepare("SELECT count(*) FROM jeton
                                  WHERE id_utilisateur = :id AND date_creation > now() - interval '1 hour'");
        $requete->bindParam(':id', $id, PDO::PARAM_INT);
        $requete->execute();
        $nbDemandes = $requete->fetchColumn();

        if ($nbDemandes < 3) {
            // 3. les anciens liens encore valides ne marchent plus : on les fait expirer maintenant
            $requete = $pdo->prepare("UPDATE jeton SET date_expiration = now()
                                      WHERE id_utilisateur = :id AND date_utilisation IS NULL AND date_expiration > now()");
            $requete->bindParam(':id', $id, PDO::PARAM_INT);
            $requete->execute();

            // 4. nouveau jeton : aléatoire, envoyé en clair par courriel, stocké HACHÉ en base
            $jeton = bin2hex(random_bytes(32));     // 64 caractères impossibles à deviner
            $jetonHash = hash('sha256', $jeton);    // ce qu'on garde en base (colonne token_hash)

            $requete = $pdo->prepare("INSERT INTO jeton (token_hash, date_expiration, id_utilisateur)
                                      VALUES (:hash, now() + interval '30 minutes', :id)");
            $requete->bindParam(':hash', $jetonHash, PDO::PARAM_STR);
            $requete->bindParam(':id', $id, PDO::PARAM_INT);
            $requete->execute();

            // 5. le lien part par courriel. APP_URL vient de la configuration, PAS de l'en-tête Host
            //    de la requête, qu'un attaquant pourrait falsifier pour envoyer un lien vers son site
            $lien = config('APP_URL') . '/reinitialiser.php?jeton=' . $jeton;
            envoyer_lien_reinitialisation($email, $lien);
        }
    }

    // 6. toujours le même message : on ne révèle pas si l'adresse a un compte
    $demandeFaite = true;
}

entete('Mot de passe oublié');
?>
<div class="carte carte-etroite">
    <h1>Mot de passe oublié</h1>

    <?php if ($demandeFaite): ?>
        <p class="message message-succes" role="status">
            Si un compte correspond à cette adresse, un courriel vient d'être envoyé avec un lien valable 30 minutes.
            Pensez à vérifier vos courriers indésirables.
        </p>
        <p><a href="index.php">Retour à l'accueil</a></p>
    <?php else: ?>
        <p>Indiquez l'adresse de votre compte : vous recevrez un lien pour choisir un nouveau mot de passe.</p>
        <form method="post" action="mot-de-passe-oublie.php">
            <?= champ_csrf() ?>
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" maxlength="254" autocomplete="email" required>
            <button type="submit" class="bouton">Recevoir le lien</button>
        </form>
        <p><a href="index.php">Retour à l'accueil</a></p>
    <?php endif; ?>
</div>
<?php pied(); ?>