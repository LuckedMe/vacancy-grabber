# Crontab on the production server

The CLI commands run inside the production `php-fpm` container, started from the host's cron with
`docker compose exec`. Nothing is installed in the image for scheduling.

Server layout, user and paths come from the VPS guide (`vps-setup` project, `docs/vps-setup.md`):

| What | Value |
|---|---|
| User | `dad` (docker works without sudo) |
| Project | `/home/dad/workspace/www/vacancy-grabber` (compose file `docker-compose.prod.yaml`, env `.env.prod.local`) |
| Cron logs | `/home/dad/workspace/www/vacancy-grabber/var/log/crontab/` (on the host, inside the project folder) |
| Backups and their log | `/home/dad/workspace/backups/` |
| Timezone | `TIMEZONE` in `.env.prod.local` (the server's own timezone does not matter for these jobs) |
| Existing crontab entry | DB backup at 03:00 (VPS guide step 17); **keep it** |

| Command | Script | What it does | Schedule (project's time) |
|---|---|---|---|
| `app:source:grab-all` | `bin/crontab/source-grab-all.sh` | Grabs all active sources and sends the Telegram report | every hour from 08:00 to 20:00 |
| `app-dev:create-demo-user` | `bin/crontab/create-demo-user.sh` | Recreates the public demo account | once a night at 04:30 |

See `docs/telegram-notifications.md` for what the Telegram report needs (bot token, chat IDs).

## Crontab entries

The jobs are scripts in `bin/crontab/` (in the repository, so they are updated by `git pull`). The crontab only
starts them:

```cron
# vacancy-grabber: grab all sources; the script runs the grab from 08:00 to 20:00 (13 runs a day)
0 * * * * /home/dad/workspace/www/vacancy-grabber/bin/crontab/source-grab-all.sh

# vacancy-grabber: recreate the demo user; the script runs it once a day, at 04:30
30 * * * * /home/dad/workspace/www/vacancy-grabber/bin/crontab/create-demo-user.sh
```

## Timezone

The hours are in the project's timezone, `TIMEZONE` in its `.env.prod.local`, not in the server's one. Cron starts
each script every hour, and the script checks the local hour of that timezone: outside its hours it exits without
running anything and without a log. So every project on the server can have its own timezone, and daylight saving
time is followed.

```bash
grep '^TIMEZONE=' .env.prod.local      # e.g. TIMEZONE=Europe/Kyiv
TZ=Europe/Kyiv date                    # the time the scripts see
```

- Use a name that exists in `/usr/share/zoneinfo/`. The old `Europe/Kiev` is read as `Europe/Kyiv`. With an empty
  or unknown name nothing is run: the script writes an error to its log and exits with code 1.
- A change of `TIMEZONE` works from the next start of the script. The application itself reads the new value only
  after `make prod-up`.
- The hours are set in the scripts: `HOUR_FROM` / `HOUR_TO` in `source-grab-all.sh`, `RUN_HOUR` in
  `create-demo-user.sh`. Change them **in the repository** and deploy.
- In a timezone with a half-hour offset the runs are shifted by those 30 minutes.

## What the scripts do

Both work the same way:

1. Find the project folder from their own location, so they work from cron's empty environment and from any
   directory.
2. Create `var/log/crontab/` if it is missing.
3. Delete their **own** log files older than 7 days (`LOG_KEEP_DAYS` in the script) before the run. Other files
   are never touched, and a failure of this step does not stop the run.
4. Read `TIMEZONE` from `.env.prod.local` and exit when it is not their hour (see "Timezone").
5. Skip the run when the previous one of the same job is still going (`flock`); the skip is written to the log.
6. Run the command with `docker compose -f docker-compose.prod.yaml --env-file .env.prod.local exec -T php-fpm
   php bin/console ...` and write the output to a new file.

| Script | Command | Log file in `var/log/crontab/` | Lock file |
|---|---|---|---|
| `source-grab-all.sh` | `app:source:grab-all` | `grab-all-YYYY-MM-DD_HHMM.log` | `/tmp/vacancy-grabber-grab-all.lock` |
| `create-demo-user.sh` | `app-dev:create-demo-user` | `demo-user-YYYY-MM-DD_HHMM.log` | `/tmp/vacancy-grabber-demo-user.lock` |

The scripts must be executable (the mode is stored in git). After a `git pull` that changed them nothing else is
needed: cron runs the file on disk at the next start. `php-fpm` must be running (`make prod-ps`); `exec` does not
start it. After `make prod-up` the container is recreated and cron keeps working, because the scripts only address
the service by name.

## The demo user job

`app-dev:create-demo-user` **deletes** the user `demo@example.com` with all its sources, vacancies, notes and grab
logs, creates it again with the password `demo` and grabs its two sources (DOU and Djinni). So whatever a visitor
changed in the public demo is gone the next morning. Other users are not touched.

- The time: 04:30 is at night, well before the first grab at 08:00, and outside the hour that daylight saving time
  skips or repeats in Kyiv (03:00-04:00). The 03:00 backup runs by the server's clock, so on a `UTC` server it comes
  after this job.
- It needs internet access to reach the job boards. When a grab fails, the demo account can be left without
  vacancies until the next run: read the log and run the script again with `--force`.
- The `app-dev:` prefix is only the command's name; it is part of the production image.

## Install

On the server (`ssh dad@100.91.57.78`), after a deploy that brought the scripts:

```bash
cd /home/dad/workspace/www/vacancy-grabber
ls -l bin/crontab/*.sh                                    # both job scripts must have the x flag
chmod +x bin/crontab/source-grab-all.sh bin/crontab/create-demo-user.sh   # only if git did not keep it

grep '^TIMEZONE=' .env.prod.local                 # the timezone of the run hours
crontab -l > ~/crontab.backup                     # keep a copy of what is there now
crontab -e                                        # add or update the entries, save
crontab -l                                        # check
```

- The 03:00 backup entry must stay.
- The scripts were moved from `bin/` to `bin/crontab/`. A line that still points at `bin/source-grab-all.sh`
  starts nothing after the deploy (and writes no log): change the path.
- Keep **one** line per job: if `crontab -l` already has a line that runs `app-dev:create-demo-user` or
  `source-grab-all.sh`, replace it instead of adding a second one.
- Do not use `crontab -r` or paste a whole new crontab over the old one: that deletes the backup entry.
  `crontab -e` asks for an editor on the first run: choose `nano`.

## Run a job by hand and read the logs

`--force` runs the command at any hour; without it the script does nothing outside its hours. The demo script
resets the live demo account at once:

```bash
cd /home/dad/workspace/www/vacancy-grabber
bin/crontab/create-demo-user.sh --force; echo "exit code: $?"      # prints nothing else, the output is in the log
cat "$(ls -t var/log/crontab/demo-user-*.log | head -1)"   # "Demo user is created: demo@example.com / demo"

bin/crontab/source-grab-all.sh --force; echo "exit code: $?"
ls -lt var/log/crontab | head
```

Did cron start the job: `grep CRON /var/log/syslog | grep vacancy-grabber`.

To change the hours, see "Timezone"; to stop a job, comment its line out with `#` (`crontab -e`). To keep logs
longer, change `LOG_KEEP_DAYS` in the script **in the repository** and deploy: an edit made on the server blocks
the next deploy.

## Troubleshooting

| Symptom | Cause |
|---|---|
| Nothing in the log, no `CRON` line in syslog | Entry not saved, or the cron service is stopped: `systemctl status cron` |
| `the input device is not a TTY` | `-T` is missing in `docker compose exec` in the script |
| `Permission denied` for the script | `chmod +x bin/crontab/<script>.sh` |
| Old logs are not deleted | Each script removes only its own logs older than 7 days, when it runs; check `ls -lt var/log/crontab` |
| `no configuration file provided` / `.env.prod.local not found` | The script is not inside the project folder (it uses `..` from its own location) |
| `service "php-fpm" is not running` | The stack is down: `make prod-up` |
| `permission denied ... docker.sock` | The crontab user is not in the `docker` group (VPS guide step 8) |
| Runs at the wrong hour | Check `TIMEZONE` in `.env.prod.local`; the crontab line must start the script **every** hour (`0 * * * *`) |
| Log says `TIMEZONE ... is empty or unknown` | Set a name from `/usr/share/zoneinfo/` in `.env.prod.local` |
| Log says `TELEGRAM_API_TOKEN is not set` | Set it in `.env.prod.local` and recreate the container (`make prod-up`) |
| Demo account has no vacancies | The grab failed or the job board answered with an error: read the `demo-user-*.log`, run the script again with `--force` |
