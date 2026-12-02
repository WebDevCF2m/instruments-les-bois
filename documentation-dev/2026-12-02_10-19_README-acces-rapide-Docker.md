# Ajout de l'accès rapide et des commandes Docker au README

- **Date** : 2026-12-02 10:19
- **Branche** : feature/04-install-bundles

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | rédaction de la section du README (ports relevés dans `compose.yaml`), rédaction de la fiche |

**Échecs et reprises** : aucun

## Fichier(s) modifié(s)

- `README.md` — modifié

## Résumé des changements

- Nouvelle section « Accès rapide (environnement de dev Docker) » en tête du README : tableau des URL locales (Nginx `:8000`, phpMyAdmin `:8080`, Mailpit `:8025`) avec les variables de surcharge des ports.
- Sous-section « Commandes Docker principales » : démarrage/arrêt, `down` / `down -v`, état et logs, shell dans `php`, Composer et console Symfony, tests.

## Raison

Demande utilisateur : retrouver immédiatement les interfaces de dev et les commandes Docker usuelles.

## Vérification

Sans objet (documentation uniquement).

## Mémoire

Inchangé.

## Message de commit proposé

```
docs: ajout des liens localhost et des commandes Docker dans le README
```
