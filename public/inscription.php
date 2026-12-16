<?php
// inscription.php : création d'un compte joueur
require __DIR__ . '/../src/session.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../src/fonctions.php';
require __DIR__ . '/../src/Utilisateur.php';
require __DIR__ . '/../src/gabarit.php';

// si on est déjà connecté, pas besoin de créer un compte
if (isset($_SESSION['id_utilisateur'])) {
    rediriger('parties.php');
}

$erreur = null;
$pseudo = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $pseudo = trim($_POST['pseudonyme'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $mdp = $_POST['mot_de_passe'] ?? '';
    $mdp2 = $_POST['confirmation'] ?? '';

    // 1. les vérifications simples
    if ($mdp !== $mdp2) {
        $erreur = "Les deux mots de passe ne sont pas identiques.";
    } elseif (!isset($_POST['consentement'])) {
        $erreur = "Vous devez accepter l'utilisation de vos données pour créer un compte.";
    } else {
        // 2. la classe vérifie le pseudo, l'e-mail et le mot de passe, puis hache le mot de passe
        try {
            $utilisateur = Utilisateur::creer($pseudo, $email, $mdp);
        } catch (InvalidArgumentException $e) {
            $erreur = $e->getMessage();
        }
    }

    // 3. si tout est bon, on enregistre le compte
    if ($erreur === null) {
        $pseudoValide = $utilisateur->getPseudonyme();
        $emailValide = $utilisateur->getEmail();
        $hash = $utilisateur->getMotDePasseHash();

        $requete = $pdo->prepare("INSERT INTO utilisateur (pseudonyme, email, mot_de_passe_hash, date_consentement_rgpd)
                                  VALUES (:pseudo, :email, :hash, now())");
        $requete->bindParam(':pseudo', $pseudoValide, PDO::PARAM_STR);
        $requete->bindParam(':email', $emailValide, PDO::PARAM_STR);
        $requete->bindParam(':hash', $hash, PDO::PARAM_STR);

        try {
            $requete->execute();
            flash("Compte créé : vous pouvez maintenant vous connecter.", "succes");
            rediriger('index.php');
        } catch (PDOException $e) {
            // 23505 = la base refuse un doublon (index unique sur le pseudo et sur l'e-mail)
            if ($e->getCode() === '23505') {
                $erreur = "Ce pseudonyme ou cette adresse e-mail est déjà utilisé.";
            } else {
                error_log("Inscription impossible : " . $e->getMessage());
                $erreur = "Une erreur est survenue, réessayez plus tard.";
            }
        }
    }
}

entete('Créer un compte');
?>
<div class="carte carte-etroite">
    <h1>Créer un compte</h1>

    <?php if ($erreur !== null): ?>
        <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <form method="post" action="inscription.php">
        <?= champ_csrf() ?>

        <label for="pseudonyme">Pseudonyme</label>
        <input type="text" id="pseudonyme" name="pseudonyme" value="<?= e($pseudo) ?>"
               minlength="3" maxlength="20" pattern="[A-Za-z0-9_\-]{3,20}" autocomplete="username" required>
        <p class="aide">3 à 20 caractères : lettres, chiffres, « _ » ou « - ». Il sera visible des autres joueurs.</p>

        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="254" autocomplete="email" required>

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="12" autocomplete="new-password" required>
        <p class="aide">12 caractères minimum. Une phrase de plusieurs mots est plus facile à retenir.</p>

        <label for="confirmation">Confirmer le mot de passe</label>
        <input type="password" id="confirmation" name="confirmation" minlength="12" autocomplete="new-password" required>

        <label class="case">
            <input type="checkbox" name="consentement" value="1" required>
            J'accepte que mon pseudonyme et mon adresse e-mail soient utilisés pour gérer mon compte de jeu (<a href="donnees-personnelles.php">en savoir plus</a>).        </label>

        <button type="submit" class="bouton">Créer mon compte</button>
    </form>
    <p><a href="index.php">Retour à l'accueil</a></p>
</div>
<?php pied(); ?>