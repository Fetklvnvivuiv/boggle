<?php
// connexion.php : traite le formulaire de connexion de la page d'accueil
require __DIR__ . '/../src/session.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../src/fonctions.php';
require __DIR__ . '/../src/Utilisateur.php';
require __DIR__ . '/../src/gabarit.php';

// cette page ne s'affiche pas : on y arrive seulement en envoyant le formulaire
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('index.php');
}
verifier_csrf();

$email = strtolower(trim($_POST['email'] ?? ''));
$mdp = $_POST['mot_de_passe'] ?? '';
$ip = adresse_ip();

// 1. Verrouillage : trop d'échecs récents pour cet identifiant ou pour cette adresse IP ?
$requete = $pdo->prepare("SELECT count(*) FROM tentative_connexion
                          WHERE NOT reussie AND lower(identifiant_saisi) = :email
                          AND date_tentative > now() - interval '15 minutes'");
$requete->bindParam(':email', $email, PDO::PARAM_STR);
$requete->execute();
$echecsCompte = $requete->fetchColumn();

$requete = $pdo->prepare("SELECT count(*) FROM tentative_connexion
                          WHERE NOT reussie AND adresse_ip = :ip
                          AND date_tentative > now() - interval '15 minutes'");
$requete->bindParam(':ip', $ip, PDO::PARAM_STR);
$requete->execute();
$echecsIp = $requete->fetchColumn();

if ($echecsCompte >= 5 || $echecsIp >= 20) {
    http_response_code(429);   // 429 = trop de requêtes
    entete('Trop de tentatives');
    echo '<div class="carte carte-etroite"><h1>Trop de tentatives</h1>';
    echo '<p>Par sécurité, la connexion est bloquée pendant 15 minutes. Réessayez plus tard.</p>';
    echo '<p><a href="index.php">Retour à l\'accueil</a></p></div>';
    pied();
    exit;
}

// 2. On cherche le compte (seulement s'il est actif)
$requete = $pdo->prepare("SELECT id_utilisateur, pseudonyme, email, mot_de_passe_hash
                          FROM utilisateur WHERE lower(email) = :email AND compte_actif");
$requete->bindParam(':email', $email, PDO::PARAM_STR);
$requete->execute();
$ligne = $requete->fetch();

// 3. On vérifie le mot de passe
$ok = false;
$idUtilisateur = null;
if ($ligne !== false) {
    $utilisateur = new Utilisateur($ligne['pseudonyme'], $ligne['email'], $ligne['mot_de_passe_hash'], $ligne['id_utilisateur']);
    $ok = $utilisateur->verifierMotDePasse($mdp);
    $idUtilisateur = $ligne['id_utilisateur'];
} else {
    // compte inconnu : on vérifie quand même un faux haché, pour que le temps de réponse
    // soit le même que pour un vrai compte (sinon on devine quels e-mails sont inscrits)
    password_verify($mdp, '$2y$10$424bTTjInM5AuKV.VBkcGuaPjHCPcX4AzxsoS.75OVt7/w6p4tYnK');
}

// 4. On garde une trace de la tentative, réussie ou non (table tentative_connexion du L2)
$reussie = $ok ? 'true' : 'false';
$requete = $pdo->prepare("INSERT INTO tentative_connexion (identifiant_saisi, adresse_ip, reussie, id_utilisateur)
                          VALUES (:identifiant, :ip, :reussie, :id)");
$identifiant = substr($email, 0, 254);   // la colonne fait 254 caractères au maximum
$requete->bindParam(':identifiant', $identifiant, PDO::PARAM_STR);
$requete->bindParam(':ip', $ip, PDO::PARAM_STR);
$requete->bindParam(':reussie', $reussie, PDO::PARAM_STR);
$requete->bindParam(':id', $idUtilisateur, PDO::PARAM_INT);
$requete->execute();

if (!$ok) {
    // même message que le compte existe ou non
    flash("Adresse e-mail ou mot de passe incorrect.", "erreur");
    rediriger('index.php');
}

// 5. Connexion réussie
session_regenerate_id(true);   // nouvel identifiant de session : contre la fixation de session
$_SESSION['id_utilisateur'] = $utilisateur->getId();
$_SESSION['pseudonyme'] = $utilisateur->getPseudonyme();

$id = $utilisateur->getId();
$requete = $pdo->prepare("UPDATE utilisateur SET date_derniere_connexion = now() WHERE id_utilisateur = :id");
$requete->bindParam(':id', $id, PDO::PARAM_INT);
$requete->execute();

rediriger('parties.php');