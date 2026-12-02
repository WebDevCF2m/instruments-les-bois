#!/bin/bash
# Initialisation MariaDB (exécutée une seule fois, à la création du volume de données).
# Accorde à l'utilisateur applicatif tous les droits sur les bases `<base>_test*`,
# afin que Symfony (env `test`) et Foundry (ResetDatabase) puissent créer, supprimer
# et recréer la base de test PHPUnit (ex. `app_test`, `app_test1`...).
#
# Le script fonctionne qu'il soit exécuté ou « sourcé » par l'entrypoint officiel
# (le bit exécutable peut être perdu sur un montage WSL) : il n'utilise ni `exit`,
# ni `set -e`.

_droits_base_test() {
    local base="${MARIADB_DATABASE:-app}"
    local utilisateur="${MARIADB_USER:-app}"

    # `_` est un joker du motif LIKE dans un GRANT : on l'échappe avec `\_`.
    # La base de test elle-même s'appelle `<base>_test` (suffixe ajouté par Symfony).
    mariadb --protocol=socket -uroot -p"${MARIADB_ROOT_PASSWORD}" <<SQL
GRANT ALL PRIVILEGES ON \`${base}\_test%\`.* TO '${utilisateur}'@'%';
FLUSH PRIVILEGES;
SQL
}

_droits_base_test
