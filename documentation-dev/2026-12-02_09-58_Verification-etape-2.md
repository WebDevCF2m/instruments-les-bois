# Vérification de l'étape 2 (squelette Symfony 7.4 LTS)

- **Date** : 2026-12-02 09:58
- **Branche** : feature/03-install-.dev-symfony

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | Relance de la stack Docker, contrôle des points de l'étape 2 de `PLAN.md`, rédaction de la fiche |

**Échecs et reprises** : `docker compose` lancé depuis le chemin UNC Windows n'a pas trouvé `compose.yaml`. Les commandes ont été relancées via `wsl -d Ubuntu`.

## Fichier(s) modifié(s)

- `documentation-dev/2026-12-02_09-58_Verification-etape-2.md` — créé

## Résumé des changements

Aucune installation à appliquer : l'étape 2 était déjà faite (commit `a56fd29`). Points contrôlés :

- Stack Docker : 5 services démarrés, `database` et `mailer` en état `healthy`.
- Versions : PHP 8.5.13 et Symfony 7.4.25 (`env: dev`, `debug: true`).
- `DATABASE_URL` pointe vers `database:3306/app` (`serverVersion=11.4.0-MariaDB`, `charset=utf8mb4`). La requête `SELECT VERSION()` renvoie `11.4.11-MariaDB`, base `app`.
- `MAILER_DSN` vaut `smtp://mailer:1025`, l'interface Mailpit répond en HTTP 200 sur le port 8025.
- `http://localhost:8000` affiche la page « Welcome to Symfony! ». Le code HTTP 404 est normal en dev tant qu'aucune route n'est définie.
- phpMyAdmin répond en HTTP 200 sur le port 8080.
- `.env.local` est absent et ignoré par `.gitignore`, tout comme `.env.*.local`.

## Raison

Contrôler que l'étape 2 de `PLAN.md` est bien en place avant d'attaquer l'étape 3 (installation des bundles).

## Vérification

Sans objet : aucun code modifié.

## Mémoire

Inchangé.

## Message de commit proposé

```
docs: fiche de vérification de l'étape 2 (squelette Symfony)
```
