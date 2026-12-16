# Boggle en ligne — rendu individuel L3 (R3.01)

Mini-site sécurisé : création de compte, connexion, récupération du mot de passe par courriel,
liste des parties (fictive) et page provisoire « Nouvelle partie ».

- Site en ligne : https://boggle-j139.onrender.com
- Base de données : schéma du module L2 (PostgreSQL), utilisé à l'identique
- Hébergement : Render (Docker, Francfort) et Neon (PostgreSQL, Francfort)

## Organisation du code

| Dossier | Contenu | Accessible depuis le web ? |
| --- | --- | --- |
| `public/` | Les pages (seul dossier servi par Apache) | Oui |
| `src/` | Session, CSRF, échappement, classe Utilisateur, courriels, gabarit | Non |
| `config/` | Lecture de la configuration, connexion PDO | Non |
| `sql/` | Historique des opérations sur la base de production | Non |

## Installation en local

1. `composer install`
2. Créer la base avec les scripts du module L2, puis donner un mot de passe au rôle `boggle_web`
3. Copier `.env.example` en `.env.local` et le compléter (ce fichier n'est jamais versionné)
4. Exporter `SMTP_USER` et `SMTP_PASS` dans le terminal (jamais dans un fichier)
5. `php -S localhost:8080 -t public`

## Données personnelles

### Traitements
| Traitement | Finalité | Base légale | Durée de conservation |
| --- | --- | --- | --- |
| Comptes joueurs | Permettre de jouer et d'accéder à son espace | Consentement (case cochée à l'inscription) | Jusqu'à la suppression du compte |
| Journal des connexions | Sécurité, blocage des attaques par force brute | Intérêt légitime | 6 mois (procédure `purger_donnees_expirees` du L2) |
| Liens de réinitialisation | Récupération du mot de passe | Exécution du service demandé | 30 minutes de validité, supprimés à la purge |

### Données collectées et justification
- `pseudonyme` : identifie le joueur auprès des autres joueurs.
- `email` : connexion et envoi du lien de réinitialisation.
- `mot_de_passe_hash` : authentification. Haché avec `password_hash()`, jamais réversible.
- `date_consentement_rgpd` : preuve du consentement donné à l'inscription.
- `date_derniere_connexion` : suivi de l'activité du compte.
- `tentative_connexion` (identifiant saisi, adresse IP, date) : détection et blocage de la force brute.

### Données volontairement non collectées
Nom, prénom, date de naissance, téléphone, adresse postale : aucune fonctionnalité du rendu
individuel n'en dépend (les colonnes du L2 restent vides).

### Hébergement
Base de données : Neon, région Europe (Francfort). Application : Render, région Frankfurt.
Courriels en ligne : relais d'envoi de l'enseignant (aucune adresse ni lien conservé en clair).

### Droits des personnes
Accès, rectification, effacement : demande à adresser au responsable du site.
L'effacement utilise la procédure `supprimer_compte` du L2 (anonymisation du compte).