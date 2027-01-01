#!/usr/bin/env bash
#
# Copy the live database to the local workspace and grab its Laravel Ukraine sources there.
# The live server cannot grab them: the site refuses its requests.
#
#   grab.sh                 new live dump, replace the local database with it, grab
#   grab.sh --skip-dump     grab with the local database as it is
#
# The grab goes through the local API as the owner of the source, so no Telegram message is sent.
# An inactive source is activated for the grab and deactivated again afterwards.

set -Eeuo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../../.." && pwd)"
LOCAL_URL="${LOCAL_URL:-https://vacancy-grabber.local}"

fail() { printf 'xx %s\n' "$*" >&2; exit 1; }

sql() {
    docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot -N "$MYSQL_DATABASE" -e "$1"' sh "$1" </dev/null
}

# api METHOD PATH [JSON]: prints the response body, fails on any status but 200.
# The token goes over stdin so that it does not show in the process list.
api() {
    local response status
    response="$(printf 'Authorization: Bearer %s\n' "${TOKEN}" | curl -ks -m 600 -X "$1" -H @- \
        -H 'Content-Type: application/json' -H 'Accept: application/json' ${3:+--data "$3"} \
        -w '\n%{http_code}' "${LOCAL_URL}$2")"
    status="${response##*$'\n'}"
    printf '%s' "${response%$'\n'*}"
    [[ ${status} == 200 ]] || { printf '\nxx %s %s: HTTP %s\n' "$1" "$2" "${status}" >&2; return 1; }
}

set_active() {
    api PATCH "/api/sources/$1" "{\"properties\":[\"active\"],\"active\":$2}" >/dev/null
}

case "${1:-}" in
    '')          dump=1 ;;
    --skip-dump) dump=0 ;;
    *)           fail "unknown option: $1" ;;
esac

cd "${APP_DIR}"

if [[ ${dump} -eq 1 ]]; then
    bin/download-live-dump.sh --new --import --yes
    # upload.sh needs to know which dump the local database came from, and that it was not replaced since
    {
        ls -1t "${APP_DIR}"/var/storage/dump-database/vacancy-grabber-*.sql.gz | head -n 1
        sql "SELECT create_time FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'"
    } >var/storage/dump-database/.imported-live-dump
fi

sources="$(sql "SELECT BIN_TO_UUID(s.id), s.active, u.email, s.url FROM sources s JOIN users u ON u.id = s.user_id
    WHERE s.grabber = 'laravel-ukraine' AND s.url IS NOT NULL")"
[[ -n ${sources} ]] || fail "no Laravel Ukraine source with a URL in the local database: add one in the web app"

ACTIVATED=""
# shellcheck disable=SC2064
trap '[[ -z ${ACTIVATED} ]] || set_active "${ACTIVATED}" false' EXIT

# repeated runs would hit the app's own limit of grabs per user; this is the local stack only
docker compose exec -T php-fpm php bin/console cache:pool:clear cache.rate_limiter </dev/null >/dev/null

failed=0
while IFS=$'\t' read -r id active email url; do
    printf '\n== Grab %s\n' "${url}"

    TOKEN="$(docker compose exec -T php-fpm php bin/console lexik:jwt:generate-token --user-class='App\Infrastructure\Security\SecurityUser' "${email}" </dev/null | grep -oE 'eyJ[A-Za-z0-9._-]+')" \
        || fail "no token for the owner of the source ${id}"

    if [[ ${active} == 0 ]]; then
        set_active "${id}" true
        ACTIVATED="${id}"
    fi

    api POST "/api/sources/${id}/grab" || failed=1
    printf '\n'

    if [[ -n ${ACTIVATED} ]]; then
        set_active "${ACTIVATED}" false
        ACTIVATED=""
    fi

    printf 'vacancies of this source: %s\n' "$(sql "SELECT COUNT(*) FROM vacancies WHERE source_id = UUID_TO_BIN('${id}')")"
done <<<"${sources}"

exit "${failed}"
