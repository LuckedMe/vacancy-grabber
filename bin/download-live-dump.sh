#!/usr/bin/env bash
#
# Download the live database from the VPS into var/storage/dump-database and, if wanted, load it into the local
# database of this project. Only --new leaves something on the server: one more backup file.
# Live: https://vacancy-grabber.lucked.me   Local: https://vacancy-grabber.local
#
#   bin/download-live-dump.sh                     download a fresh dump, then ask whether to import it
#   bin/download-live-dump.sh --import            download and import
#   bin/download-live-dump.sh --new               make a new backup file on the server, then download it
#   bin/download-live-dump.sh --latest            download the newest existing backup, make nothing
#   bin/download-live-dump.sh --file PATH         import an already downloaded dump, download nothing
#
# Options:
#   --new           run BACKUP_SCRIPT on the server first and download the file it made. The file stays in
#                   BACKUP_DIR; the script also removes backups older than 7 days, as it does every night
#   --latest        copy the newest backup from BACKUP_DIR (no load on the live database)
#   --file PATH     import this *.sql.gz file (implies --import)
#   --import        replace the local database with the dump
#   --no-import     only download, do not ask
#   -y, --yes       do not ask for confirmation before replacing the local database
#   -h, --help      this help
#
# Environment (all optional):
#   DEPLOY_HOST     ssh target                        (default: dad@100.91.57.78, Tailscale IP)
#   DEPLOY_DIR      project folder on the server      (default: /home/dad/workspace/www/vacancy-grabber)
#   BACKUP_DIR      backups on the server             (default: /home/dad/workspace/backups/dump)
#   BACKUP_SCRIPT   backup script for --new           (default: /home/dad/workspace/backups/backup-vacancy-grabber.sh)
#   LOCAL_DATABASE  local database to replace         (default: the one of the local mysql container).
#                   With another name the dump is only loaded there: no migrations.
#   LOCAL_URL       local site checked after an import (default: https://vacancy-grabber.local/)
#
# An import drops the local database first (after saving it to var/storage/dump-database/local-before-import-*.sql.gz),
# loads the dump, empties the message queue and runs the migrations. The test database is not touched.
#
# A dump holds real users' data (emails, password hashes, Telegram names). var/ is ignored by git and Docker builds;
# do not copy the files elsewhere and delete them when you are done.

set -Eeuo pipefail
shopt -u expand_aliases   # never expand the user's shell aliases
umask 077                 # dumps are readable by their owner only

DEPLOY_HOST="${DEPLOY_HOST:-dad@100.91.57.78}"
DEPLOY_DIR="${DEPLOY_DIR:-/home/dad/workspace/www/vacancy-grabber}"
BACKUP_DIR="${BACKUP_DIR:-/home/dad/workspace/backups/dump}"
BACKUP_SCRIPT="${BACKUP_SCRIPT:-/home/dad/workspace/backups/backup-vacancy-grabber.sh}"
LOCAL_DATABASE="${LOCAL_DATABASE:-}"
LOCAL_URL="${LOCAL_URL:-https://vacancy-grabber.local/}"

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DUMP_DIR="${APP_DIR}/var/storage/dump-database"
PART=""

info() { printf '   %s\n' "$*"; }
step() { printf '\n== %s\n' "$*"; }
fail() { printf 'xx %s\n' "$*" >&2; exit 1; }

usage() {
    sed -n '2,/^$/p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
}

# run a mysql client command inside the local mysql container, as root, without the password on a command line
local_mysql() {
    docker compose exec -T mysql sh -c 'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; '"$1"
}

# a complete dump is a sound gzip file that ends with mysqldump's trailer
check_dump() {
    gzip -t "$1" 2>/dev/null || fail "not a sound gzip file: $1"
    gzip -dc "$1" | tail -n 5 | grep -q '^-- Dump completed' || fail "the dump is incomplete: $1"
}

download() {
    local source="$1" name remote_file

    mkdir -p "${DUMP_DIR}"
    if [[ ${source} == new ]]; then
        step "Make a new backup on ${DEPLOY_HOST}"
        ssh "${DEPLOY_HOST}" "bash '${BACKUP_SCRIPT}'" </dev/null
    fi
    if [[ ${source} != stream ]]; then
        step "Find the newest backup on ${DEPLOY_HOST}"
        remote_file="$(ssh "${DEPLOY_HOST}" "ls -1t '${BACKUP_DIR}'/vacancy-grabber-*.sql.gz | head -n 1")"
        [[ -n ${remote_file} ]] || fail "no backup in ${BACKUP_DIR}"
        name="$(basename "${remote_file}")"
    else
        name="vacancy-grabber-live-$(date +%F_%H%M%S).sql.gz"
    fi

    DUMP_FILE="${DUMP_DIR}/${name}"
    PART="${DUMP_FILE}.part"

    step "Download ${name}"
    if [[ ${source} != stream ]]; then
        ssh "${DEPLOY_HOST}" "cat '${remote_file}'" > "${PART}"
    else
        # the script goes over stdin; docker compose must not read the rest of it, hence </dev/null
        ssh "${DEPLOY_HOST}" 'bash -s' > "${PART}" <<REMOTE
set -eo pipefail
cd '${DEPLOY_DIR}'
docker compose -f docker-compose.prod.yaml --env-file .env.prod.local exec -T mysql \\
    sh -c 'MYSQL_PWD="\$MYSQL_ROOT_PASSWORD" exec mysqldump --single-transaction --routines --no-tablespaces -uroot "\$MYSQL_DATABASE"' \\
    </dev/null | gzip
REMOTE
    fi

    check_dump "${PART}"
    mv "${PART}" "${DUMP_FILE}"
    PART=""
    info "saved ${DUMP_FILE} ($(du -h "${DUMP_FILE}" | cut -f1))"
}

import() {
    local assume_yes="$1" app_database database backup answer

    check_dump "${DUMP_FILE}"
    [[ -n "$(docker compose ps --status running --quiet mysql)" ]] || fail "the local mysql container is not running: make docker-up"

    app_database="$(docker compose exec -T mysql printenv MYSQL_DATABASE)"
    database="${LOCAL_DATABASE:-${app_database}}"
    [[ ${database} =~ ^[A-Za-z0-9_]+$ ]] || fail "unusable database name: ${database}"
    [[ ${database} != mysql && ${database} != sys && ${database} != *_schema ]] || fail "refusing to replace the system database ${database}"

    if [[ ${assume_yes} -ne 1 ]]; then
        [[ -t 0 ]] || fail "replacing the local database needs a confirmation: run in a terminal or pass --yes"
        read -r -p "Replace the local database \"${database}\" with $(basename "${DUMP_FILE}")? [y/N] " answer
        [[ ${answer} == [yY] ]] || { info "not imported"; return 0; }
    fi

    mkdir -p "${DUMP_DIR}"
    if [[ -n "$(local_mysql "mysql -uroot -N -e \"SHOW DATABASES LIKE '${database}'\"")" ]]; then
        step "Back up the local database ${database}"
        backup="${DUMP_DIR}/local-before-import-$(date +%F_%H%M%S).sql.gz"
        local_mysql "exec mysqldump --single-transaction --routines --no-tablespaces -uroot ${database}" | gzip > "${backup}"
        check_dump "${backup}"
        info "saved ${backup}"
        info "to restore it: bin/download-live-dump.sh --file ${backup}"
    fi

    step "Import into ${database}"
    local_mysql "exec mysql -uroot -e 'DROP DATABASE IF EXISTS ${database}; CREATE DATABASE ${database} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'"
    gzip -dc "${DUMP_FILE}" | local_mysql "exec mysql -uroot ${database}"

    # messages queued on live must never be handled here: they could reach real users
    if [[ -n "$(local_mysql "mysql -uroot -N ${database} -e \"SHOW TABLES LIKE 'messenger_messages'\"")" ]]; then
        local_mysql "exec mysql -uroot ${database} -e 'DELETE FROM messenger_messages'"
        info "message queue emptied"
    fi

    if [[ ${database} == "${app_database}" ]]; then
        step "Run the local migrations"
        docker compose exec -T php-fpm php bin/console doctrine:migrations:migrate --no-interaction

        step "Check ${LOCAL_URL}"
        # -k: the local certificate is self-signed
        info "HTTP $(curl -ks -o /dev/null -m 30 -w '%{http_code}' "${LOCAL_URL}" || true): sign in with a live account"
    fi

    info "imported $(local_mysql "mysql -uroot -N -e \"SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${database}'\"") tables"
}

main() {
    local source=stream do_import="" assume_yes=0 file=""

    while [[ $# -gt 0 ]]; do
        case "$1" in
            --new|--latest)
                         [[ ${source} == stream || ${source} == "${1#--}" ]] || fail "--new and --latest exclude each other"
                         source="${1#--}"; shift ;;
            --file)      file="${2:?--file needs a path}"; do_import=1; shift 2 ;;
            --import)    do_import=1; shift ;;
            --no-import) do_import=0; shift ;;
            -y|--yes)    assume_yes=1; shift ;;
            -h|--help)   usage; return 0 ;;
            *)           echo "Unknown option: $1 (see --help)" >&2; return 2 ;;
        esac
    done

    [[ -z ${file} || ${source} == stream ]] || fail "--file downloads nothing: drop --${source}"
    [[ -z ${file} || -f ${file} ]] || fail "no such file: ${file}"
    [[ -z ${file} ]] || file="$(realpath "${file}")"
    cd "${APP_DIR}"
    trap '[[ -z ${PART} ]] || rm -f "${PART}"' EXIT

    if [[ -n ${file} ]]; then
        DUMP_FILE="${file}"
    else
        download "${source}"
    fi

    # without --import or --no-import: ask in a terminal, otherwise only download
    if [[ -z ${do_import} ]]; then
        if [[ -t 0 ]]; then do_import=1; else do_import=0; fi
    fi

    if [[ ${do_import} -eq 1 ]]; then
        import "${assume_yes}"
    else
        info "to import it: bin/download-live-dump.sh --file ${DUMP_FILE}"
    fi
}

main "$@"
