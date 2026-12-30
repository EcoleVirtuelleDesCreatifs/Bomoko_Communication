#!/usr/bin/env bash
# Mise à jour du site en production : sauvegarde de la base, code, migrations, caches.
# Sur le serveur, depuis la racine du projet : bash outils/deployer.sh
# En cas d'échec, l'ancien code est remis et le site rouvre ; la sauvegarde reste dans storage/app/private/sauvegardes.
set -Eeuo pipefail
cnf=
main() {
  cd "$(git rev-parse --show-toplevel)"                             # fonctionne aussi avec : bash <(git show FETCH_HEAD:outils/deployer.sh)
  local branch=site-bomoko-communication old dir file
  [ -d /opt/php8.3/bin ] && export PATH="/opt/php8.3/bin:$PATH"
  [ -f .env ] || { echo "ARRÊT : pas de fichier .env ici ($PWD)."; exit 1; }
  php -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);' || { echo "ARRÊT : PHP 8.2 ou plus est nécessaire."; exit 1; }
  git diff --quiet HEAD -- || { echo "ARRÊT : des fichiers du site ont été modifiés sur le serveur. Rien n'a été changé."; git status --short --untracked-files=no; exit 1; }
  local mask; mask=$(umask); umask 077                            # sauvegarde lisible par le seul propriétaire
  old=$(git rev-parse HEAD)
  dir=storage/app/private/sauvegardes; mkdir -p "$dir"
  file="$dir/base-$(date +%Y%m%d-%H%M%S).sql.gz"

  echo "1/5 Sauvegarde de la base"
  cnf=$(mktemp); trap 'rm -f "$cnf"' EXIT
  # Accès lus dans la configuration du site, sans jamais les afficher. SQLite : copie cohérente faite par le moteur lui-même.
  local kind; kind=$(CNF="$cnf" OUT="${file%.gz}" php -r '
    require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $c = config("database.connections." . config("database.default"));
    if ($c["driver"] === "sqlite") {
        $db = Illuminate\Support\Facades\DB::connection(); $out = getenv("OUT"); $db->statement("VACUUM INTO " . $db->getPdo()->quote($out));
        $copy = new PDO("sqlite:" . $out); $n = fn ($p) => (int) $p->query("select count(*) from users")->fetchColumn();
        if ($copy->query("pragma integrity_check")->fetchColumn() !== "ok" || $n($copy) !== $n($db->getPdo())) { fwrite(STDERR, "Copie incorrecte.\n"); exit(1); }
        echo "sqlite"; exit;
    }
    if (!in_array($c["driver"], ["mysql", "mariadb"], true)) { fwrite(STDERR, "Type de base non prévu.\n"); exit(1); }
    $q = fn ($v) => "\"" . addcslashes((string) $v, "\\\"") . "\"";
    file_put_contents(getenv("CNF"), "[client]\nhost=" . $q($c["host"]) . "\nport=" . (int) $c["port"] . "\nuser=" . $q($c["username"]) . "\npassword=" . $q($c["password"]) . "\n"); echo $c["database"];') || { echo "ARRÊT : sauvegarde impossible. Rien n'a été changé."; exit 1; }
  if [ "$kind" = sqlite ]; then
    gzip "${file%.gz}"; gzip -t "$file"
  else
    local dump; dump=$(command -v mysqldump || command -v mariadb-dump) || { echo "ARRÊT : mysqldump introuvable, donc pas de sauvegarde. Rien n'a été changé."; exit 1; }
    "$dump" --defaults-extra-file="$cnf" --single-transaction --no-tablespaces "$kind" | gzip > "$file"
    gunzip -c "$file" | tail -c 400 | grep -q "Dump completed" || { echo "ARRÊT : sauvegarde incomplète. Rien n'a été changé."; exit 1; }
  fi
  echo "    $file ($(du -h "$file" | cut -f1))"

  umask "$mask"

  echo "2/5 Récupération du code"
  git fetch -q origin "$branch"
  git merge-base --is-ancestor HEAD FETCH_HEAD 2>/dev/null || [ "$(git rev-parse --is-shallow-repository)" = true ] || { echo "ARRÊT : le code du serveur a divergé de la branche. Rien n'a été changé."; exit 1; }
  local new; new=$(git rev-parse FETCH_HEAD)

  back() {
    trap - ERR; set +e
    echo "ÉCHEC : retour à l'ancien code ($(git rev-parse --short "$old"))."
    git reset -q --hard "$old"; php artisan optimize:clear >/dev/null 2>&1; php artisan optimize >/dev/null 2>&1; php artisan up
    echo "Le site est rouvert. Sauvegarde de la base : $file"; echo "Copiez les lignes ci-dessus pour analyser l'erreur."
    exit 1
  }
  trap back ERR
  php artisan down --retry=60
  git reset -q --hard "$new"

  echo "3/5 Dépendances"
  if git diff --quiet "$old" "$new" -- composer.lock; then echo "    inchangées"; else composer install --no-dev --optimize-autoloader --no-interaction; fi

  echo "4/5 Base de données"
  php artisan optimize:clear >/dev/null
  php artisan migrate --force

  echo "5/5 Caches et réouverture"
  php artisan optimize >/dev/null
  php artisan up
  trap - ERR
  ls -1t "$dir"/base-*.sql.gz | tail -n +11 | xargs -r rm -f         # garder les dix dernières sauvegardes
  echo "TERMINÉ : version $(git rev-parse --short HEAD) en ligne."
}
main "$@"; exit
