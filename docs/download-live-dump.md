# Live database on your machine

`bin/download-live-dump.sh` downloads the production database from the VPS into this project and can load it into the local database. Only `--new` leaves something on the server: one more backup file.

| | |
|---|---|
| Live site | <https://vacancy-grabber.lucked.me> |
| Local site | <https://vacancy-grabber.local> |
| Dumps | `var/storage/dump-database/` |

## Before the first run

- SSH access to the server without a password prompt: `ssh dad@100.91.57.78` (Tailscale must be connected).
- The local stack is running, for an import: `make docker-up`.

Server setup, where the nightly backups come from: [vps-setup/docs/vps-setup.md](../../vps-setup/docs/vps-setup.md).

## Usage

Run from the project root.

```bash
bin/download-live-dump.sh              # fresh dump, then asks whether to import it
bin/download-live-dump.sh --no-import  # fresh dump, download only
bin/download-live-dump.sh --import     # fresh dump, import (asks to confirm)
bin/download-live-dump.sh --new        # make a new backup file on the server, then download it
bin/download-live-dump.sh --latest     # the newest existing backup, make nothing
bin/download-live-dump.sh --file var/storage/dump-database/<name>.sql.gz   # import a downloaded dump
```

| Option | Effect |
|---|---|
| `--new` | make a new backup file on the server with `BACKUP_SCRIPT`, then download it |
| `--latest` | copy the newest existing backup; puts no load on the live database, but can be up to a day old |
| `--file PATH` | import this file, download nothing |
| `--import` | replace the local database with the dump |
| `--no-import` | download only, do not ask |
| `-y`, `--yes` | import without the confirmation question |
| `-h`, `--help` | help |

Without a terminal (cron, pipe) the script only downloads, unless `--import` or `--file` is given together with `--yes`.

| Variable | Default |
|---|---|
| `DEPLOY_HOST` | `dad@100.91.57.78` |
| `DEPLOY_DIR` | `/home/dad/workspace/www/vacancy-grabber` |
| `BACKUP_DIR` | `/home/dad/workspace/backups/dump` |
| `BACKUP_SCRIPT` | `/home/dad/workspace/backups/backup-vacancy-grabber.sh` |
| `LOCAL_DATABASE` | the database of the local `mysql` container |
| `LOCAL_URL` | `https://vacancy-grabber.local/` |

To look at the data without touching your own database, load it under another name. Migrations and the site check are then skipped:

```bash
LOCAL_DATABASE=live_copy bin/download-live-dump.sh --import
```

## Which dump to take

| Command | New file on the server | How old is the data |
|---|---|---|
| no option | no, the dump is streamed to your machine | now |
| `--new` | yes, `BACKUP_DIR/vacancy-grabber-<date>_<time>.sql.gz` | now |
| `--latest` | no | up to a day |

`--new` runs the script of the nightly backup, so it does what that does: it also deletes server backups older than 7 days, and the new file expires the same way. `--new` and `--latest` exclude each other.

## What happens

1. A fresh dump is made with `mysqldump` in the production `mysql` container and streamed over SSH; no file is left on the server. With `--new` the server writes the backup file first and that file is copied.
2. The file is checked: a sound gzip file that ends with mysqldump's "Dump completed" line. A broken download is removed.
3. It is saved as `vacancy-grabber-live-<date>_<time>.sql.gz` (with `--new` or `--latest`, under the backup's own name), readable by you only.

An import then:

1. saves the current local database as `local-before-import-<date>_<time>.sql.gz`;
2. drops the database, creates it again and loads the dump;
3. empties `messenger_messages`, so that messages queued on live are never handled locally;
4. runs the local migrations, in case the code is ahead of production;
5. checks that the local site answers.

The test database is not touched.

## Restore your previous local database

```bash
bin/download-live-dump.sh --file var/storage/dump-database/local-before-import-<date>_<time>.sql.gz
```

## Upload back to live

This script only downloads. The one case that goes the other way is Laravel Ukraine, which the live server can not grab: the skill [`/grab-laravel-ukraine-database`](../.claude/skills/grab-laravel-ukraine-database/SKILL.md) grabs on a fresh copy of live and can then replace the live database with the local one.

## Care with live data

- A dump holds real users' emails, password hashes and Telegram names. `var/` is ignored by git and by Docker builds. Do not copy the files elsewhere, and delete them when you are done: the script never removes old dumps.
- After an import the local accounts and passwords are those of production.
- With a real Telegram bot token in `.env.local`, a local grab can message real users. Use the token of a test bot.

## Troubleshooting

| Message or problem | Cause and fix |
|---|---|
| `ssh: connect to host ... timed out` | Tailscale is not connected. |
| `the local mysql container is not running` | `make docker-up` |
| `replacing the local database needs a confirmation` | run in a terminal, or add `--yes` |
| `not a sound gzip file` / `the dump is incomplete` | the download broke off: run again |
| an import failed half way | restore `local-before-import-*`, as above |
