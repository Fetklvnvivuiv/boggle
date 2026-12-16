<?php
// reinitialiser.php : choix d'un nouveau mot de passe grâce au lien reçu par courriel
require __DIR__ . '/../src/session.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../src/fonctions.php';
require __DIR__ . '/../src/Utilisateur.php';
require __DIR__ . '/../src/gabarit.php';
require __DIR__ . '/../src/courriel.php';

// le jeton est dans l'adresse de la page : on interdit au navigateur de l'envoyer
// à un autre site (en-tête Referer) si l'utilisateur clique sur un lien externe
header('Referrer-Policy: no-referrer');

// le jeton arrive dans l'URL (lien du courriel), puis dans le formulaire (champ caché)
$jeton = $_POST['jeton'] ?? ($_GET['jeton'] ?? '');
$erreur = null;
$jetonValide = false;

// 1. on vérifie le jeton : le bon format, puis en base, ni utilisé ni expiré
if (is_string($jeton) && preg_match('/^[0-9a-f]{64}$/', $jeton)) {
    $jetonHash = hash('sha256', $jeton);
    $requete = $pdo->prepare("SELECT id_jeton, id_utilisateur FROM jeton
                              WHERE token_hash = :hash AND date_utilisation IS NULL AND date_expiration > now()");
    $requete->bindParam(':hash', $jetonHash, PDO::PARAM_STR);
    $requete->execute();
    $ligne = $requete->fetch();

    if ($ligne !== false) {
        $jetonValide = true;
        $idJeton = $ligne['id_jeton'];
        $idUtilisateur = $ligne['id_utilisateur'];
    }
}

// 2. le formulaire est envoyé avec un jeton valable
if ($jetonValide && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $mdp = $_POST['mot_de_passe'] ?? '';
    $mdp2 = $_POST['confirmation'] ?? '';

    if ($mdp !== $mdp2) {
        $erreur = "Les deux mots de passe ne sont pas identiques.";
    } else {
        $erreur = Utilisateur::erreurMotDePasse($mdp);   // null si le mot de passe est correct
    }

    if ($erreur === null) {
        $hash = password_hash($mdp, PASSWORD_DEFAULT);

        // les deux modifications ensemble, ou aucune (transaction)
        $pdo->beginTransaction();

        // a. le jeton est marqué comme utilisé, SEULEMENT s'il ne l'était pas déjà
        $requete = $pdo->prepare("UPDATE jeton SET date_utilisation = now()
                                  WHERE id_jeton = :id AND date_utilisation IS NULL AND date_expiration > now()");
        $requete->bindParam(':id', $idJeton, PDO::PARAM_INT);
        $requete->execute();

        if ($requete->rowCount() === 1) {
            // b. on change le mot de passe
            $requete = $pdo->prepare("UPDATE utilisateur SET mot_de_passe_hash = :hash
                                      WHERE id_utilisateur = :id AND compte_actif");
            $requete->bindParam(':hash', $hash, PDO::PARAM_STR);
            $requete->bindParam(':id', $idUtilisateur, PDO::PARAM_INT);
            $requete->execute();
            $pdo->commit();

            // on prévient le joueur : si ce n'est pas lui qui a changé le mot de passe, il le saura
            $requete = $pdo->prepare("SELECT email FROM utilisateur WHERE id_utilisateur = :id");
            $requete->bindParam(':id', $idUtilisateur, PDO::PARAM_INT);
            $requete->execute();
            envoyer_confirmation_changement($requete->fetchColumn());

            flash("Votre mot de passe a été modifié : vous pouvez vous connecter.", "succes");
            rediriger('index.php');
        } else {
            // le jeton a servi entre-temps (par exemple dans un autre onglet)
            $pdo->rollBack();
            $jetonValide = false;
        }
    }
}

entete('Nouveau mot de passe');
?>
<div class="carte carte-etroite">
    <h1>Nouveau mot de passe</h1>

    <?php if (!$jetonValide): ?>
        <p class="message message-erreur" role="alert">
            Ce lien n'est pas valable : il a déjà servi ou il a expiré.
        </p>
        <p><a href="mot-de-passe-oublie.php">Faire une nouvelle demande</a></p>
    <?php else: ?>
        <?php if ($erreur !== null): ?>
            <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
        <?php endif; ?>

        <form method="post" action="reinitialiser.php">
            <?= champ_csrf() ?>
            <input type="hidden" name="jeton" value="<?= e($jeton) ?>">

            <label for="mot_de_passe">Nouveau mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="12" autocomplete="new-password" required>
            <p class="aide">12 caractères minimum.</p>

            <label for="confirmation">Confirmer le mot de passe</label>
            <input type="password" id="confirmation" name="confirmation" minlength="12" autocomplete="new-password" required>

            <button type="submit" class="bouton">Enregistrer</button>
        </form>
    <?php endif; ?>
</div>
<?php pied(); ?>