#!/usr/bin/env bash
set -euo pipefail

app=${1:?Expected the unpacked application directory}
revision=${2:?Expected the Git revision}
[[ $revision =~ ^[0-9a-f]{40}$ ]]

base=/srv/flumen-app
state=/var/lib/flumen-app
release="$base/releases/$revision"
test -f "$state/.env"
test -f "$state/database.sqlite"

exec 9>"$base/.deploy.lock"
flock --timeout 30 9

staging=$(mktemp -d "$base/releases/.staging.XXXXXX")
trap 'if [ -d "$staging" ]; then sudo -n rm -rf -- "$staging"; fi' EXIT
if [[ ! -d "$release" ]]; then
    cp -a "$app/." "$staging/"
    chmod 0755 "$staging"
    ln -s "$state/.env" "$staging/.env"
    sudo -n chown -R www-data:www-data "$staging/storage" "$staging/bootstrap/cache"
    mv "$staging" "$release"
fi

cd "$release"
sudo -n -u www-data php8.5 artisan optimize --no-interaction
sudo -n -u www-data php8.5 artisan migrate --force --no-interaction

switch_release() {
    ln -sfn "$1" "$base/.current-next"
    mv -Tf "$base/.current-next" "$base/current"
}

previous=$(readlink -f "$base/current")
switch_release "$release"
if ! curl -fsS --max-time 10 -o /dev/null http://127.0.0.1:8080/up ||
   ! curl -fsS --max-time 10 -o /dev/null http://127.0.0.1:8080/; then
    switch_release "$previous"
    printf 'Health check failed. Restored the previous app release. Database migrations remain applied.\n' >&2
    exit 1
fi

printf 'Deployed %s. Homepage and health endpoint passed.\n' "$revision"
