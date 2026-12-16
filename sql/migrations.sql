-- sql/migrations.sql
-- Historique des opérations faites sur la base de PRODUCTION (Neon, Francfort), dans l'ordre.

-- 2026-12-14 : création de la base boggle sur Neon (projet en région eu-central-1, Francfort)
-- et installation du schéma du module L2 : scripts 01_schema, 02_securite, 04_fonctions,
-- 04_triggers et 03_index, sans les données de démonstration.
-- Mot de passe du rôle boggle_web défini par ALTER ROLE ... PASSWORD (Neon refuse \password),
-- généré avec random_bytes et transmis par une variable psql : il n'apparaît dans aucun fichier.