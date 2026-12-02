# Conversation entre Claude et moi

[Retour au README.md](README.md)

Claude ne suit pas ce fichier.

    claude
    => Lance l'étape 1 avec l'agent devops
    -> ok
    -> que reste il à faire?
    -> préviens-moi quand l'agent devops a fini
    => Lance l'étape 2 avec l'agent dev-symfony

Changement de branche : feature/03-install-.dev-symfony

    claude
    /doctor
    => 1 tout nettoyer
    => 2 non, demander
     /clear
    ❯ ok
```bash
Bonjour. La branche actuelle est feature/03-install-.dev-symfony et l'arbre de travail est propre.

D'après le point de reprise, l'étape 1 (stack Docker) est faite. La prochaine est l'étape 2 de PLAN.md :

1. dev-symfony crée le squelette Symfony 7.4 LTS --webapp dans le conteneur php.
2. verificateur passe les lints (conteneur, Twig, YAML) et PHPUnit. C'est le premier passage où ils pourront tourner, puisqu'ils n'étaient pas exécutables à l'étape 1.
3. J'écris la fiche dans documentation-dev/ et je mets à jour le point de reprise.

    => Je lance l'étape 2 ?

    -> OUI 

    => passe composer.json à php >=8.5

    -> mémorise l'état actuel pour une autre session
```

### Etape 2

branch `03-install-.dev-symfony`

Lancement et fermeture de docker

# Action

    claude
    -> vérifie si les images docker sont bien fermées
    => oui
    Je doute car elles semblent ouvertes

Lancement des commandes manuelles dans WSL (sur la bonne branche)

```bash
# fermeture des images docker sans perte de données
docker compose down
```
```bash
# ouvertures des images avec mise à jour si nécessaire sans perte de données
docker compose up -d --build
```

    claude
    -> Vérifie et applique les installations de l'étape 2 du plan
    Avant l'étape 3, .claude/MEMORY.md liste encore 3 points ouverts à trancher :
    1. composer.json exige "php": ">=8.2". Faut-il l'aligner sur >=8.5 ?
    2. declare(strict_types=1); manque dans public/index.php et config/*.php. On l'ajoute, ou on tolère ces fichiers générés ?
    3. Le APP_SECRET de dev dans .env.dev est à valider.
    -> oui, tranchons les 3 points ouverts
    -> 8.2 => 8.5
    -> Ajouter strict_types partout
    -> Garder dans .env.dev (Recommandé)

Corrections appliquées

## Etape 3

branch `feature/04-install-bundles`

### Action

    claude
    -> Rajoute moi au début du README.md les liens vers les localhost utilisables (nginx, phpmyadmin, mailpit), et les commandes principales de gestion de docker

Le rajout est fait, je n'ai gardé qu'une partie des chemins

Je vais créer des raccourcis dans `WSL`

```bash
nano ~/.bashrc

# Ne rien effacer, rajouter en dehors des conditions (où il y a déjà des alias)

alias dphp='docker compose exec php bash'
alias dup='docker compose up -d --build'
alias ddo='docker compose down'
```

Il faut fermer les invites de commandes, puis on peut tester les raccoourcis

### Pour composer

Il faut l'ouvrir via l'image PHP, donc :

```bash
dup # démarrage docker
dphp # en rentre dans l'image PHP
composer update
```

## Etape 4

branch `feature/05-datas-models`

### Actions

    claude
    => Passe à l'étape 4 : modèle de données
    => Modèle de données : faut-il une entité Brand (marque : Buffet Crampon, Selmer, Yamaha…) à côté de Category ? Elle doit être tranchée avant la première migration.
    -> oui
    => Compte obligatoire (Recommandé) -> oui
    -> Benelux + France
    
### Etape 5

branch `feature/05-demo-and-datas`

### Actions

    claude
    Passe à l'étape 5 : données de démo
    => c'est fait lance les tests
    -> Mémorise où on en est pour une prochaine session