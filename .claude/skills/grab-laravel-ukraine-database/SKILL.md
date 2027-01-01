---
name: grab-laravel-ukraine-database
description: Use when Laravel Ukraine vacancies have to be grabbed or brought to live - "grab laravel-ukraine", "upload the local database to live", "run the Laravel Ukraine source", "get the new Laravel vacancies" - or when the live grab of laravelukraine.com fails with "The site refused the request" (HTTP 403).
---

# grab-laravel-ukraine-database

The live server cannot grab laravelukraine.com: the site refuses its requests with a 403. The grab runs on the
local workspace instead, on a fresh copy of the live database.

Source URL: <https://laravelukraine.com/jobs/format-remote/employment-full-time/tech-symfony>

## Run

The dev stack must be up (`make docker-up`) and the VPS reachable over ssh.

```bash
bash .claude/skills/grab-laravel-ukraine-database/scripts/grab.sh              # new live dump, import, grab
bash .claude/skills/grab-laravel-ukraine-database/scripts/grab.sh --skip-dump  # grab again, keep the local database
```

The script:

1. runs `bin/download-live-dump.sh --new --import --yes`: a new backup on the server, loaded into the local
   database after saving it to `var/storage/dump-database/local-before-import-*.sql.gz`;
2. grabs every Laravel Ukraine source through the local API as its owner, which sends no Telegram message;
3. activates an inactive source for the grab and deactivates it again;
4. clears the local rate limiter first, so that repeated runs are not answered with 429.

Report per source the URL, the created and updated counts and the number of vacancies. Say if the URL is not the
one above. Until the upload below, the grabbed vacancies exist in the local database only.

## Upload to live

```bash
bash .claude/skills/grab-laravel-ukraine-database/scripts/upload.sh --check  # read only: is an upload possible?
bash .claude/skills/grab-laravel-ukraine-database/scripts/upload.sh --yes    # replace the live database
```

The upload **replaces the whole live database** with the local one. Run it right after `grab.sh` (without
`--skip-dump`), and only after the user has confirmed this upload: run `--check`, say what will be replaced, ask,
then use `--yes`. A request to grab is not a request to upload.

It refuses when live changed since the dump (a sign-up, an edit, the hourly cron grab), when the local database was
replaced in between or has other migrations than live. It stops nginx and the worker for the import, keeps the
old live database as `vacancy-grabber-before-upload-*.sql.gz` in the server's backup folder and puts it back if the
import fails. Do not get past a refusal by editing the marker or importing by hand: grab again.

## Rules

- Do not grab with `app:source:grab-all`: it grabs every user's sources and sends them Telegram messages.
- Do not work around a refusal by the site (proxy, disguised requests). Report it.
- The dump holds real users' data: do not print emails or copy the files elsewhere.
