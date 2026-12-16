<?php
// config/config.php — lit la configuration du site.
// En développement : le fichier .env.local (non versionné, voir .gitignore).
// En production (Render) : les variables d'environnement du conteneur.

function config(string $cle): ?string
{
    // « static » : le tableau garde sa valeur d'un appel à l'autre,
    // donc .env.local n'est lu qu'une seule fois par requête.
    static $local = null;

    if ($local === null) {
        $local  = [];
        $chemin = dirname(__DIR__) . '/.env.local';   // racine du projet, HORS de public/
        if (is_readable($chemin)) {
            foreach (file($chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
                $ligne = trim($ligne);
                // on saute les commentaires et les lignes sans « = »
                if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
                    continue;
                }
                [$nom, $valeur] = explode('=', $ligne, 2);
                $local[trim($nom)] = trim($valeur);
            }
        }
    }

    // 1. la valeur de .env.local si elle existe, 2. sinon la variable d'environnement
    if (isset($local[$cle])) {
        return $local[$cle];
    }
    $valeur = getenv($cle);
    return $valeur === false ? null : $valeur;
}