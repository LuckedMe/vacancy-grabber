#!/usr/bin/env bash
#
# Replace the LIVE database with the local one, after grab.sh has loaded a live dump locally and grabbed.
#
#   upload.sh --check    only say whether an upload is possible; changes nothing
#   upload.sh            ask, then upload
#   upload.sh --yes      upload without asking
#
# It refuses when live has changed since the dump was taken: those changes would be lost. During the upload nginx
# and the worker are stopped and the cron jobs are locked out; the live database is saved first and put back
# if the import fails.

set -Eeuo pipefail
umask 077

DEPLOY_HOST="${DEPLOY_HOST:-dad@100.91.57.78}"
DEPLOY_DIR="${DEPLOY_DIR:-/home/dad/workspace/www/vacancy-grabber}"
BACKUP_DIR="${BACKUP_DIR:-/home/dad/workspace/backups/dump}"

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../../.." && pwd)"
DUMP_DIR="${APP_DIR}/var/storage/dump-database"
MARKER="${DUMP_DIR}/.imported-live-dump"

fail() { printf 'xx %s\n' "$*" >&2; exit 1; }

local_mysql() {
    docker compose exec -T mysql sh -c 'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; '"$1" </dev/null
}

# the data of a dump, without the comments and settings that differ from run to run
# (-a: the binary ids would otherwise make grep drop the lines)
fingerprint() {
    gzip -dc "$1" | LC_ALL=C grep -a '^INSERT INTO' | sha256sum | cut -d' ' -f1
}

check=0 yes=0
case "${1:-}" in
    '')      ;;
    --check) check=1 ;;
    --yes)   yes=1 ;;
    *)       fail "unknown option: $1" ;;
esac

cd "${APP_DIR}"

# --- the local database must be the imported live dump ---------------------------------------------------------
[[ -f ${MARKER} ]] || fail "no record of an imported live dump: run grab.sh (without --skip-dump) first"
{ read -r dump; read -r imported_at; } <"${MARKER}"
[[ -f ${dump} ]] || fail "the imported dump is gone (${dump}): run grab.sh again"
now_at="$(local_mysql 'mysql -uroot -N -e "SELECT create_time FROM information_schema.tables WHERE table_schema = \"$MYSQL_DATABASE\" AND table_name = \"users\""')"
[[ ${now_at} == "${imported_at}" ]] || fail "the local database was replaced since grab.sh imported the live dump: run grab.sh again"

versions() { grep -oE 'Version[0-9]{14}' | sort -u; }
diff <(gzip -dc "${dump}" | LC_ALL=C grep -a '^INSERT INTO `doctrine_migration_versions`' | versions) \
     <(local_mysql 'mysql -uroot -N "$MYSQL_DATABASE" -e "SELECT version FROM doctrine_migration_versions"' | versions) >/dev/null \
    || fail "the local database has other migrations than live: deploy first, then run grab.sh again"

expected="$(fingerprint "${dump}")"

if [[ ${check} -eq 0 && ${yes} -eq 0 ]]; then
    [[ -t 0 ]] || fail "replacing the live database needs a confirmation: run in a terminal or pass --yes"
    read -r -p "Replace the LIVE database on ${DEPLOY_HOST} with the local one? Type \"live\": " answer
    [[ ${answer} == live ]] || fail "nothing was uploaded"
fi

# --- upload ----------------------------------------------------------------------------------------------------
upload=""
if [[ ${check} -eq 0 ]]; then
    upload="${BACKUP_DIR}/upload-$(date +%F_%H%M%S).sql.gz"
    local_dump="${DUMP_DIR}/$(basename "${upload}")"
    local_mysql 'exec mysqldump --single-transaction --routines --no-tablespaces -uroot "$MYSQL_DATABASE"' | gzip >"${local_dump}"
    gzip -dc "${local_dump}" | tail -n 5 | grep -q '^-- Dump completed' || fail "the local dump is incomplete"
    ssh "${DEPLOY_HOST}" "umask 077; cat > '${upload}'" <"${local_dump}"
fi

ssh "${DEPLOY_HOST}" "bash -s -- '${DEPLOY_DIR}' '${BACKUP_DIR}' '${expected}' '${upload}'" <<'REMOTE'
set -Eeuo pipefail
umask 077
cd "$1"
backup_dir="$2" expected="$3" upload="$4"
compose=(docker compose -f docker-compose.prod.yaml --env-file .env.prod.local)

fail() { printf 'xx %s\n' "$*" >&2; exit 1; }
# docker compose must not read the rest of this script, hence the redirections of stdin
dump_live() {
    "${compose[@]}" exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump --single-transaction --routines --no-tablespaces -uroot "$MYSQL_DATABASE"' </dev/null | gzip
}
load() {
    "${compose[@]}" exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "DROP DATABASE IF EXISTS \`$MYSQL_DATABASE\`; CREATE DATABASE \`$MYSQL_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"' </dev/null
    gzip -dc "$1" | "${compose[@]}" exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot "$MYSQL_DATABASE"'
}
fingerprint() { gzip -dc "$1" | LC_ALL=C grep -a '^INSERT INTO' | sha256sum | cut -d' ' -f1; }

current="${backup_dir}/vacancy-grabber-before-upload-$(date +%F_%H%M%S).sql.gz"
stopped=0 replacing=0
cleanup() {
    status=$?
    set +e
    if [[ ${replacing} -eq 1 ]]; then
        if load "${current}"; then
            echo "xx the import failed: the live database was put back" >&2
        else
            echo "xx the import AND the restore failed: nginx and the worker stay stopped; restore ${current}" >&2
            stopped=0
        fi
    fi
    [[ ${stopped} -eq 0 ]] || "${compose[@]}" start nginx worker </dev/null
    [[ -z ${upload} ]] || rm -f "${upload}"
    exit "${status}"
}

if [[ -z ${upload} ]]; then
    current="$(mktemp)"
    trap 'rm -f "${current}"' EXIT
    dump_live >"${current}"
    [[ $(fingerprint "${current}") == "${expected}" ]] || fail "live has changed since the dump was taken: run grab.sh again"
    echo "   live is unchanged since the dump: an upload is possible"
    exit 0
fi

trap cleanup EXIT
# the locks of the cron jobs, and of a deploy
exec 7>/tmp/vacancy-grabber-grab-all.lock 8>/tmp/vacancy-grabber-demo-user.lock 9>/tmp/vacancy-grabber-deploy.lock
for fd in 7 8 9; do flock -n "${fd}" || fail "a cron job or a deploy is running on the server: try again later"; done

stopped=1
"${compose[@]}" stop nginx worker </dev/null
dump_live >"${current}"
gzip -dc "${current}" | tail -n 5 | grep -q '^-- Dump completed' || fail "the backup of live is incomplete"
[[ $(fingerprint "${current}") == "${expected}" ]] || fail "live has changed since the dump was taken: run grab.sh again"
echo "   live saved to ${current}"

replacing=1
load "${upload}"
replacing=0
echo "   the live database was replaced with the local one"
REMOTE

[[ ${check} -eq 1 ]] || rm -f "${local_dump}" "${MARKER}"
