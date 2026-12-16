<?php
// src/Utilisateur.php — un joueur (table utilisateur du module L2).
// Les règles de validation reprennent EXACTEMENT les contraintes CHECK de la base :
// le PHP refuse une donnée avant même de l'envoyer, la base reste le dernier rempart.

class Utilisateur
{
    // Mêmes règles que ck_utilisateur_pseudonyme (01_schema.sql du L2)
    public const MOTIF_PSEUDONYME = '/^[A-Za-z0-9_-]{3,20}$/';
    // CNIL (délibération 2022-100) : 12 caractères minimum avec blocage après échecs.
    public const MDP_MIN = 12;
    // bcrypt (PASSWORD_DEFAULT) ignore tout ce qui dépasse 72 octets : on refuse au-delà.
    public const MDP_MAX_OCTETS = 72;

    private ?int $id;
    private string $pseudonyme;
    private string $email;
    private string $motDePasseHash;   // le HACHÉ, jamais le mot de passe en clair

    public function __construct(string $pseudonyme, string $email, string $motDePasseHash, ?int $id = null)
    {
        if (!preg_match(self::MOTIF_PSEUDONYME, $pseudonyme)) {
            throw new InvalidArgumentException('Le pseudonyme doit faire de 3 à 20 caractères : lettres, chiffres, « _ » ou « - ».');
        }
        $email = strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Adresse e-mail invalide.');
        }
        $this->pseudonyme     = $pseudonyme;
        $this->email          = $email;
        $this->motDePasseHash = $motDePasseHash;
        $this->id             = $id;
    }

    /** Vérifie la politique de mot de passe. Renvoie un message d'erreur, ou null si c'est bon. */
    public static function erreurMotDePasse(string $clair): ?string
    {
        if (mb_strlen($clair) < self::MDP_MIN) {
            return 'Le mot de passe doit faire au moins ' . self::MDP_MIN . ' caractères.';
        }
        if (strlen($clair) > self::MDP_MAX_OCTETS) {
            return 'Le mot de passe est trop long (72 octets au maximum).';
        }
        return null;
    }

    /** Fabrique un joueur à partir d'un mot de passe en clair : le clair n'est jamais conservé. */
    public static function creer(string $pseudonyme, string $email, string $motDePasseClair): self
    {
        $erreur = self::erreurMotDePasse($motDePasseClair);
        if ($erreur !== null) {
            throw new InvalidArgumentException($erreur);
        }
        return new self($pseudonyme, $email, password_hash($motDePasseClair, PASSWORD_DEFAULT));
    }

    /** Le SEUL endroit où l'on compare un mot de passe. */
    public function verifierMotDePasse(string $clair): bool
    {
        return password_verify($clair, $this->motDePasseHash);
    }

    public function getId(): ?int            { return $this->id; }
    public function getPseudonyme(): string  { return $this->pseudonyme; }
    public function getEmail(): string       { return $this->email; }
    public function getMotDePasseHash(): string { return $this->motDePasseHash; }
}