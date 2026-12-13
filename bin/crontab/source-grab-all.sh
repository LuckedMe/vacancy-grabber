#!/usr/bin/env bash
#
# Cron job: grab all sources (app:source:grab-all) in the production php-fpm container.
# Runs on the HOST. The crontab of the server user starts it every hour, see docs/crontab.md:
#
#   0 * * * * /home/dad/workspace/www/vacancy-grabber/bin/crontab/source-grab-all.sh
#
# The grab runs only from HOUR_FROM to HOUR_TO in the project's timezone, TIMEZONE of .env.prod.local,
# whatever timezone the server has; at other hours the script exits silently.
# "source-grab-all.sh --force" grabs right away, at any hour.
#
# Every run writes its own log file var/log/crontab/grab-all-YYYY-MM-DD_HHMM.log;
# the log files older than LOG_KEEP_DAYS days are deleted before the grab.

set -u

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
LOG_DIR="${APP_DIR}/var/log/crontab"
LOG_KEEP_DAYS=7
LOCK_FILE=/tmp/vacancy-grabber-grab-all.lock
HOUR_FROM=8
HOUR_TO=20

mkdir -p "${LOG_DIR}"

# delete the old logs (the grab must run even if it fails)
find "${LOG_DIR}" -name 'grab-all-*.log' -mtime "+${LOG_KEEP_DAYS}" -delete || true

cd "${APP_DIR}" || exit 1

# the project's timezone; quotes, spaces, CR and a trailing comment are removed
TZ="$(grep -E '^TIMEZONE=' .env.prod.local | tail -1 | cut -d= -f2- | sed 's/#.*//' | tr -d "\"' \r")"
# the old name, which the server's tzdata may not know
[[ "${TZ}" == Europe/Kiev ]] && TZ=Europe/Kyiv

# "date" silently uses UTC for an unknown name, so check it
if [[ -z "${TZ}" || ! -f "/usr/share/zoneinfo/${TZ}" ]]; then
    echo "$(date '+%F %T') TIMEZONE '${TZ}' in .env.prod.local is empty or unknown, nothing was run" \
        | tee -a "${LOG_DIR}/grab-all-$(date +%F_%H%M).log" >&2
    exit 1
fi
export TZ

# not the time for it
HOUR=$((10#$(date +%H)))
if [[ "${1:-}" != --force ]] && (( HOUR < HOUR_FROM || HOUR > HOUR_TO )); then
    exit 0
fi

LOG_FILE="${LOG_DIR}/grab-all-$(date +%F_%H%M).log"

# skip the run when the previous one is still going
exec 9>"${LOCK_FILE}"
flock -n 9 || { echo "$(date '+%F %T') previous run is still going, skipped" >> "${LOG_FILE}"; exit 0; }

docker compose -f docker-compose.prod.yaml --env-file .env.prod.local \
    exec -T php-fpm php bin/console app:source:grab-all --no-interaction >> "${LOG_FILE}" 2>&1
